<?php

/**
 * This file is part of the bitrix24-php-sdk package.
 *
 * © Maksim Mesilov <mesilov.maxim@gmail.com>
 *
 * For the full copyright and license information, please view the MIT-LICENSE.txt
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Bitrix24\SDK\Tests\Unit\Core;

use Bitrix24\SDK\Application\ApplicationStatus;
use Bitrix24\SDK\Core\ApiLevelErrorHandler;
use Bitrix24\SDK\Core\Contracts\ApiClientInterface;
use Bitrix24\SDK\Core\Contracts\ApiVersion;
use Bitrix24\SDK\Core\Core;
use Bitrix24\SDK\Core\Credentials\ApplicationProfile;
use Bitrix24\SDK\Core\Credentials\AuthToken;
use Bitrix24\SDK\Core\Credentials\Credentials;
use Bitrix24\SDK\Core\Credentials\Endpoints;
use Bitrix24\SDK\Core\Credentials\RenewedAuthToken as CredentialsRenewedAuthToken;
use Bitrix24\SDK\Core\Credentials\Scope;
use Bitrix24\SDK\Core\Credentials\WebhookUrl;
use Bitrix24\SDK\Core\Exceptions\AuthForbiddenException;
use Bitrix24\SDK\Core\Exceptions\PortalUnavailableException;
use Bitrix24\SDK\Core\Exceptions\TransportException;
use Bitrix24\SDK\Core\Response\DTO\RenewedAuthToken;
use Bitrix24\SDK\Events\AuthTokenRenewedEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Contracts\HttpClient\ResponseInterface;

#[CoversClass(Core::class)]
class CoreTest extends TestCase
{
    #[Test]
    #[TestDox('call() throws PortalUnavailableException when 302 redirect stays on the same domain')]
    public function testCallThrowsPortalUnavailableExceptionOnSameDomainRedirect(): void
    {
        $domainUrl = 'https://myportal.example.com';
        $redirectLocation = $domainUrl . '/bitrix/coupon_activation.php';

        $mockResponse = $this->createStub(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(302);
        $mockResponse->method('getHeaders')->willReturn(['location' => [$redirectLocation]]);

        $credentials = Credentials::createFromWebhook(new WebhookUrl($domainUrl . '/rest/1/token/'));
        $mockApiClient = $this->createStub(ApiClientInterface::class);
        $mockApiClient->method('getCredentials')->willReturn($credentials);
        $mockApiClient->method('getResponse')->willReturn($mockResponse);

        $core = new Core(
            $mockApiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            new EventDispatcher(),
            new NullLogger()
        );

        $this->expectException(PortalUnavailableException::class);
        $this->expectExceptionMessageMatches('/portal redirect loop detected/');
        $core->call('app.info');
    }

    #[Test]
    #[TestDox('call() does NOT throw PortalUnavailableException when 302 redirect is to a different domain')]
    public function testCallDoesNotThrowOnDifferentDomainRedirect(): void
    {
        $oldDomain = 'https://old-portal.example.com';
        $newDomain = 'https://new-portal.example.com';
        $redirectLocation = $newDomain . '/rest/app.info';

        // First response: 302 redirect to new domain
        $redirectResponse = $this->createStub(ResponseInterface::class);
        $redirectResponse->method('getStatusCode')->willReturn(302);
        $redirectResponse->method('getHeaders')->willReturn(['location' => [$redirectLocation]]);

        // Second response: 200 OK after domain change
        $okResponse = $this->createStub(ResponseInterface::class);
        $okResponse->method('getStatusCode')->willReturn(200);
        $okResponse->method('toArray')->willReturn([
            'result' => [],
            'time' => ['start' => 0.0, 'finish' => 0.0, 'duration' => 0.0, 'processing' => 0.0, 'date_start' => '', 'date_finish' => ''],
        ]);

        $credentials = Credentials::createFromWebhook(new WebhookUrl($oldDomain . '/rest/1/token/'));
        $mockApiClient = $this->createStub(ApiClientInterface::class);
        $mockApiClient->method('getCredentials')->willReturn($credentials);
        $mockApiClient->method('getResponse')->willReturnOnConsecutiveCalls($redirectResponse, $okResponse);

        $core = new Core(
            $mockApiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            new EventDispatcher(),
            new NullLogger()
        );

        // Should NOT throw PortalUnavailableException — domain change is a valid scenario
        $this->expectNotToPerformAssertions();

        try {
            $core->call('app.info');
        } catch (PortalUnavailableException) {
            $this->fail('PortalUnavailableException must NOT be thrown for a real domain change redirect');
        } catch (\Throwable) {
            // Other exceptions (e.g. from Response parsing) are acceptable in this unit test context
        }
    }

    #[Test]
    #[TestDox('call() routes v3 unauthorized error arrays through the API error handler')]
    public function testCallRoutesV3UnauthorizedErrorArrayThroughApiLevelErrorHandler(): void
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(401);
        $response->method('toArray')->willReturn([
            'error' => [
                'code' => 'BITRIX_REST_V3_EXCEPTION_ACCESSDENIEDEXCEPTION',
                'message' => 'Access denied',
            ],
        ]);

        $credentials = Credentials::createFromWebhook(new WebhookUrl('https://myportal.example.com/rest/1/token/'));
        $apiClient = $this->createStub(ApiClientInterface::class);
        $apiClient->method('getCredentials')->willReturn($credentials);
        $apiClient->method('getResponse')->willReturn($response);

        $core = new Core(
            $apiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            new EventDispatcher(),
            new NullLogger()
        );

        $this->expectException(AuthForbiddenException::class);

        $core->call('documentation', apiVersion: ApiVersion::v3);
    }

    /**
     * @param class-string<RenewedAuthToken> $tokenClass
     */
    #[DataProvider('renewedAuthTokenClassProvider')]
    #[Test]
    #[TestDox('call() preserves API version when repeating a request after expired_token renewal')]
    public function testCallPreservesApiVersionAfterExpiredTokenRenewal(string $tokenClass): void
    {
        $expiredTokenResponse = $this->createStub(ResponseInterface::class);
        $expiredTokenResponse->method('getStatusCode')->willReturn(401);
        $expiredTokenResponse->method('toArray')->willReturn(['error' => 'expired_token']);

        $okResponse = $this->createStub(ResponseInterface::class);
        $okResponse->method('getStatusCode')->willReturn(200);

        $credentials = Credentials::createFromOAuth(
            new AuthToken('old-access-token', 'old-refresh-token', time() - 3600),
            new ApplicationProfile('client-id', 'client-secret', new Scope(['tasks'])),
            new Endpoints('https://myportal.example.com', 'https://oauth.bitrix.info/')
        );
        $renewedAuthToken = new $tokenClass(
            new AuthToken('new-access-token', 'new-refresh-token', time() + 3600),
            'member-id',
            'https://myportal.example.com',
            'https://oauth.bitrix.info/',
            ApplicationStatus::subscription(),
            'myportal.example.com'
        );

        $capturedApiVersions = [];
        $responses = [$expiredTokenResponse, $okResponse];

        $apiClient = $this->createMock(ApiClientInterface::class);
        $apiClient->method('getCredentials')->willReturn($credentials);
        $apiClient->expects($this->once())->method('getNewAuthToken')->willReturn($renewedAuthToken);
        $apiClient
            ->expects($this->exactly(2))
            ->method('getResponse')
            ->willReturnCallback(
                static function (string $apiMethod, array $parameters, ApiVersion $apiVersion) use (&$capturedApiVersions, &$responses): ResponseInterface {
                    $capturedApiVersions[] = $apiVersion;

                    return array_shift($responses);
                }
            );

        $dispatchedTokens = [];
        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addListener(
            AuthTokenRenewedEvent::class,
            static function (AuthTokenRenewedEvent $event) use (&$dispatchedTokens): void {
                $dispatchedTokens[] = $event->getRenewedToken();
            }
        );

        $core = new Core(
            $apiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            $eventDispatcher,
            new NullLogger()
        );

        $core->call('tasks.task.get', ['id' => 1], ApiVersion::v3);

        $this->assertSame([ApiVersion::v3, ApiVersion::v3], $capturedApiVersions);
        $this->assertSame([$renewedAuthToken], $dispatchedTokens);
        $this->assertSame($renewedAuthToken->authToken, $credentials->getAuthToken());
    }

    /**
     * @return array<string, array{class-string<RenewedAuthToken>}>
     */
    public static function renewedAuthTokenClassProvider(): array
    {
        return [
            'legacy DTO' => [RenewedAuthToken::class],
            'credentials' => [CredentialsRenewedAuthToken::class],
        ];
    }

    #[Test]
    #[TestDox('call() injects auth_connector into request parameters when it is set')]
    public function testCallInjectsAuthConnectorWhenSet(): void
    {
        $capturedParameters = [];
        $core = $this->makeCoreWithParameterCapture($capturedParameters);
        $core->setAuthConnector('my_sync');

        try {
            $core->call('crm.deal.update', ['id' => 1]);
        } catch (\Throwable) {
            // response parsing is irrelevant — assertion is on the captured outgoing parameters
        }

        $this->assertArrayHasKey('auth_connector', $capturedParameters);
        $this->assertSame('my_sync', $capturedParameters['auth_connector']);
    }

    #[Test]
    #[TestDox('call() does NOT inject auth_connector when it is not set')]
    public function testCallDoesNotInjectAuthConnectorWhenNotSet(): void
    {
        $capturedParameters = [];
        $core = $this->makeCoreWithParameterCapture($capturedParameters);

        try {
            $core->call('crm.deal.update', ['id' => 1]);
        } catch (\Throwable) {
        }

        $this->assertArrayNotHasKey('auth_connector', $capturedParameters);
    }

    #[Test]
    #[TestDox('call() does NOT overwrite an explicit auth_connector passed in parameters')]
    public function testCallDoesNotOverwriteExplicitAuthConnector(): void
    {
        $capturedParameters = [];
        $core = $this->makeCoreWithParameterCapture($capturedParameters);
        $core->setAuthConnector('global_connector');

        try {
            $core->call('crm.deal.update', ['id' => 1, 'auth_connector' => 'explicit_connector']);
        } catch (\Throwable) {
        }

        $this->assertSame('explicit_connector', $capturedParameters['auth_connector']);
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('nonOkResponseWithoutApiLevelErrorProvider')]
    #[Test]
    #[TestDox('call() throws TransportException when a non-200 response carries no api-level error')]
    public function testCallThrowsTransportExceptionOnNonOkResponseWithoutApiLevelError(int $httpStatus, array $body): void
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($httpStatus);
        $response->method('toArray')->willReturn($body);

        $apiClient = $this->createStub(ApiClientInterface::class);
        $apiClient->method('getCredentials')->willReturn(
            Credentials::createFromWebhook(new WebhookUrl('https://myportal.example.com/rest/1/token/'))
        );
        $apiClient->method('getResponse')->willReturn($response);

        $core = new Core(
            $apiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            new EventDispatcher(),
            new NullLogger()
        );

        try {
            $core->call('crm.item.list');
            $this->fail('A non-200 response without an api-level error must not produce a Response');
        } catch (TransportException $exception) {
            $this->assertSame($httpStatus, $exception->getCode());
            $this->assertStringContainsString('HTTP ' . $httpStatus, $exception->getMessage());
            $this->assertStringContainsString('crm.item.list', $exception->getMessage());
            $this->assertStringNotContainsString('Bad gateway', $exception->getMessage());
        }
    }

    /**
     * @return \Generator<string, array{int, array<string, mixed>}>
     */
    public static function nonOkResponseWithoutApiLevelErrorProvider(): \Generator
    {
        yield '400 with a message only' => [400, ['message' => 'Bad gateway']];
        yield '403 with an empty list' => [403, []];
        yield '429 with a result only' => [429, ['result' => []]];
        yield '502 with a message only' => [502, ['message' => 'Bad gateway']];
        yield '503 with a message only' => [503, ['message' => 'Bad gateway']];
    }

    #[Test]
    #[TestDox('call() throws the same TransportException when the repeated request after expired_token gets a non-200 response without an api-level error')]
    public function testCallThrowsTransportExceptionOnNonOkResponseAfterExpiredTokenRenewal(): void
    {
        $expiredTokenResponse = $this->createStub(ResponseInterface::class);
        $expiredTokenResponse->method('getStatusCode')->willReturn(401);
        $expiredTokenResponse->method('toArray')->willReturn(['error' => 'expired_token']);

        $badGatewayResponse = $this->createStub(ResponseInterface::class);
        $badGatewayResponse->method('getStatusCode')->willReturn(502);
        $badGatewayResponse->method('toArray')->willReturn(['message' => 'Bad gateway']);

        $credentials = Credentials::createFromOAuth(
            new AuthToken('old-access-token', 'old-refresh-token', time() - 3600),
            new ApplicationProfile('client-id', 'client-secret', new Scope(['tasks'])),
            new Endpoints('https://myportal.example.com', 'https://oauth.bitrix.info/')
        );
        $renewedAuthToken = new CredentialsRenewedAuthToken(
            new AuthToken('new-access-token', 'new-refresh-token', time() + 3600),
            'member-id',
            'https://myportal.example.com',
            'https://oauth.bitrix.info/',
            ApplicationStatus::subscription(),
            'myportal.example.com'
        );

        $apiClient = $this->createStub(ApiClientInterface::class);
        $apiClient->method('getCredentials')->willReturn($credentials);
        $apiClient->method('getNewAuthToken')->willReturn($renewedAuthToken);
        $apiClient->method('getResponse')->willReturnOnConsecutiveCalls($expiredTokenResponse, $badGatewayResponse);

        $core = new Core(
            $apiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            new EventDispatcher(),
            new NullLogger()
        );

        try {
            $core->call('crm.item.list');
            $this->fail('A non-200 response without an api-level error must not produce a Response');
        } catch (TransportException $exception) {
            $this->assertSame(502, $exception->getCode());
            $this->assertStringContainsString('HTTP 502', $exception->getMessage());
            $this->assertStringNotContainsString('unknown error', $exception->getMessage());
        }
    }

    /**
     * Builds a Core whose ApiClient records the parameters passed to getResponse().
     *
     * @param array<string, mixed> $capturedParameters captured by reference
     */
    private function makeCoreWithParameterCapture(array &$capturedParameters): Core
    {
        $okResponse = $this->createStub(ResponseInterface::class);
        $okResponse->method('getStatusCode')->willReturn(200);
        $okResponse->method('toArray')->willReturn([
            'result' => [],
            'time' => ['start' => 0.0, 'finish' => 0.0, 'duration' => 0.0, 'processing' => 0.0, 'date_start' => '', 'date_finish' => ''],
        ]);

        $apiClient = $this->createStub(ApiClientInterface::class);
        $apiClient->method('getCredentials')->willReturn(
            Credentials::createFromWebhook(new WebhookUrl('https://myportal.example.com/rest/1/token/'))
        );
        $apiClient->method('getResponse')->willReturnCallback(
            function (string $apiMethod, array $parameters, ApiVersion $apiVersion) use (&$capturedParameters, $okResponse): ResponseInterface {
                $capturedParameters = $parameters;

                return $okResponse;
            }
        );

        return new Core(
            $apiClient,
            new ApiLevelErrorHandler(new NullLogger()),
            new EventDispatcher(),
            new NullLogger()
        );
    }
}
