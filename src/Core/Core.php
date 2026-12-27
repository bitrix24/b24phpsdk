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

namespace Bitrix24\SDK\Core;

use Bitrix24\SDK\Core\Commands\Command;
use Bitrix24\SDK\Core\Contracts\ApiClientInterface;
use Bitrix24\SDK\Core\Contracts\ApiVersion;
use Bitrix24\SDK\Core\Contracts\CoreInterface;
use Bitrix24\SDK\Core\Exceptions\BaseException;
use Bitrix24\SDK\Core\Exceptions\InvalidArgumentException;
use Bitrix24\SDK\Core\Exceptions\MethodConfirmWaitingException;
use Bitrix24\SDK\Core\Exceptions\OperationTimeLimitExceededException;
use Bitrix24\SDK\Core\Exceptions\PortalUnavailableException;
use Bitrix24\SDK\Core\Exceptions\PortalDomainChangeRejectedException;
use Bitrix24\SDK\Core\Exceptions\QueryLimitExceededException;
use Bitrix24\SDK\Core\Exceptions\ResponseDecodingException;
use Bitrix24\SDK\Core\Exceptions\TransportException;
use Bitrix24\SDK\Core\OperatingLimit\OperatingTracker;
use Bitrix24\SDK\Core\Response\Response;
use Bitrix24\SDK\Events\AuthTokenRenewedEvent;
use Bitrix24\SDK\Events\PortalDomainUrlChangedEvent;
use Bitrix24\SDK\Events\PortalDomainUrlChangingEvent;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class Core implements CoreInterface
{
    private ?string $authConnector = null;

    public function __construct(
        protected ApiClientInterface $apiClient,
        protected ApiLevelErrorHandler $apiLevelErrorHandler,
        protected EventDispatcherInterface $eventDispatcher,
        protected LoggerInterface $logger,
        protected ?OperatingTracker $operatingTracker = null
    ) {
    }

    #[\Override]
    public function setAuthConnector(?string $authConnector): void
    {
        $this->authConnector = $authConnector;
    }

    #[\Override]
    public function getAuthConnector(): ?string
    {
        return $this->authConnector;
    }

    /**
     * @param non-empty-string $apiMethod
     * @throws BaseException
     * @throws InvalidArgumentException
     * @throws MethodConfirmWaitingException
     * @throws QueryLimitExceededException
     * @throws TransportException
     */
    #[\Override]
    public function call(string $apiMethod, array $parameters = [], ApiVersion $apiVersion = ApiVersion::v1): Response
    {
        if ($this->authConnector !== null && !array_key_exists('auth_connector', $parameters)) {
            // inject offline-events source key to avoid event cycles;
            // the guard also prevents double-injection on recursive retry (302 / expired_token)
            $parameters['auth_connector'] = $this->authConnector;
        }

        $this->logger->debug(
            'call.start',
            [
                'apiMethod' => $apiMethod,
                'parameters' => $parameters,
                'apiVersion' => $apiVersion->value,
            ]
        );

        $response = null;
        try {
            // make async request
            $apiCallResponse = $this->apiClient->getResponse($apiMethod, $parameters, apiVersion: $apiVersion);
            $this->logger->debug(
                'call.responseInfo',
                [
                    'httpStatus' => $apiCallResponse->getStatusCode(),
                ]
            );
            switch ($apiCallResponse->getStatusCode()) {
                case StatusCodeInterface::STATUS_OK:
                    //todo check with empty response size from server
                    $response = new Response(
                        $apiCallResponse,
                        new Command($apiMethod, $parameters, version: $apiVersion),
                        $this->apiLevelErrorHandler,
                        $this->logger,
                        $this->operatingTracker
                    );
                    break;
                case StatusCodeInterface::STATUS_FOUND:
                    // change domain url
                    $portalOldDomainUrlHost = $this->apiClient->getCredentials()->getDomainUrl();
                    $newDomain = parse_url($apiCallResponse->getHeaders(false)['location'][0]);
                    $portalNewDomainUrlHost = sprintf('%s://%s', $newDomain['scheme'], $newDomain['host']);

                    // Guard against infinite recursion: if the redirect stays on the same domain,
                    // this is NOT a domain-migration — e.g. an expired-license redirect to
                    // /bitrix/coupon_activation.php. Recursing would loop forever.
                    if ($portalNewDomainUrlHost === $portalOldDomainUrlHost) {
                        throw new PortalUnavailableException(
                            sprintf(
                                'portal redirect loop detected: domain did not change (%s), redirect location: %s',
                                $portalOldDomainUrlHost,
                                $apiCallResponse->getHeaders(false)['location'][0]
                            )
                        );
                    }

                    $portalDomainUrlChangingEvent = new PortalDomainUrlChangingEvent($portalOldDomainUrlHost, $portalNewDomainUrlHost);
                    $this->eventDispatcher->dispatch($portalDomainUrlChangingEvent);
                    if ($portalDomainUrlChangingEvent->isDenied()) {
                        throw new PortalDomainChangeRejectedException(
                            $portalOldDomainUrlHost,
                            $portalNewDomainUrlHost,
                            $portalDomainUrlChangingEvent->getDenialReason()
                        );
                    }

                    $this->apiClient->getCredentials()->changeDomainUrl($portalNewDomainUrlHost);
                    $this->logger->debug('domain url changed', [
                        'oldDomainUrl' => $portalOldDomainUrlHost,
                        'newDomainUrl' => $portalNewDomainUrlHost,
                    ]);

                    // repeat api-call to new domain url
                    $response = $this->call($apiMethod, $parameters, $apiVersion);
                    $this->logger->debug(
                        'api call repeated to new domain url',
                        [
                            'domainUrl' => $portalNewDomainUrlHost,
                            'repeatedApiMethod' => $apiMethod,
                            'httpStatusCode' => $response->getHttpResponse()->getStatusCode(),
                        ]
                    );
                    // dispatch event, application listeners update domain url host in accounts repository
                    $this->eventDispatcher->dispatch(new PortalDomainUrlChangedEvent($portalOldDomainUrlHost, $portalNewDomainUrlHost));
                    break;
                case StatusCodeInterface::STATUS_BAD_REQUEST:
                    $body = $apiCallResponse->toArray(false);
                    $this->logger->notice(
                        'bad request',
                        [
                            'rawResponse' => $body,
                        ]
                    );
                    $this->apiLevelErrorHandler->handle($body);
                    break;
                case StatusCodeInterface::STATUS_UNAUTHORIZED:
                    $body = $apiCallResponse->toArray(false);
                    $this->logger->debug(
                        'UNAUTHORIZED request',
                        [
                            'rawResponse' => $body,
                        ]
                    );

                    if (is_array($body['error'] ?? null)) {
                        $this->apiLevelErrorHandler->handle($body);
                        throw new BaseException('UNAUTHORIZED request error');
                    }

                    switch (strtolower((string)$body['error'])) {
                        case 'expired_token':
                            // renew access token
                            $renewedToken = $this->apiClient->getNewAuthToken();
                            $this->logger->debug(
                                'access token renewed',
                                [
                                    'newAccessToken' => $renewedToken->authToken->accessToken,
                                    'newRefreshToken' => $renewedToken->authToken->refreshToken,
                                    'newExpires' => $renewedToken->authToken->expires,
                                    'appStatus' => $renewedToken->applicationStatus->getStatusCode(),
                                ]
                            );
                            $this->apiClient->getCredentials()->setAuthToken($renewedToken->authToken);

                            // dispatch event for save new auth token in storage
                            $this->eventDispatcher->dispatch(new AuthTokenRenewedEvent($renewedToken));

                            // repeat previous api-call with new auth token
                            $response = $this->call($apiMethod, $parameters, $apiVersion);
                            $this->logger->debug(
                                'api call repeated',
                                [
                                    'repeatedApiMethod' => $apiMethod,
                                    'httpStatusCode' => $response->getHttpResponse()->getStatusCode(),
                                ]
                            );

                            break;
                        case 'method_confirm_waiting':
                            throw new MethodConfirmWaitingException(
                                $apiMethod,
                                sprintf('api call method «%s» revoked, waiting confirm from portal administrator', $apiMethod)
                            );
                        default:
                            throw new BaseException('UNAUTHORIZED request error');
                    }

                    break;
                case StatusCodeInterface::STATUS_FORBIDDEN:
                    $body = $apiCallResponse->toArray(false);
                    $this->logger->warning(
                        'bitrix24 portal authorisation forbidden',
                        [
                            'apiMethod' => $apiMethod,
                            'b24DomainUrl' => $this->apiClient->getCredentials()->getDomainUrl(),
                            'rawResponse' => $body,
                        ]
                    );
                    $this->apiLevelErrorHandler->handle($body);
                    break;
                case StatusCodeInterface::STATUS_SERVICE_UNAVAILABLE:
                    $body = $apiCallResponse->toArray(false);
                    $this->logger->notice(
                        'bitrix24 portal unavailable',
                        [
                            'rawResponse' => $body,
                        ]
                    );
                    $this->apiLevelErrorHandler->handle($body);
                    break;
                case StatusCodeInterface::STATUS_TOO_MANY_REQUESTS:
                    $body = $apiCallResponse->toArray(false);
                    $this->logger->notice(
                        'too many requests',
                        [
                            'apiMethod' => $apiMethod,
                            'rawResponse' => $body,
                        ]
                    );
                    try {
                        $this->apiLevelErrorHandler->handle($body);
                    } catch (OperationTimeLimitExceededException $exception) {
                        throw new OperationTimeLimitExceededException(
                            $exception->getMessage(),
                            $exception->getCode(),
                            $exception,
                            $apiMethod,
                            null,
                            $this->operatingTracker?->getLastOperatingResetAt($apiMethod)
                        );
                    }

                    break;
                default:
                    $body = $apiCallResponse->toArray(false);
                    $this->logger->notice(
                        'unhandled server status',
                        [
                            'httpStatus' => $apiCallResponse->getStatusCode(),
                            'rawResponse' => $body,
                        ]
                    );
                    $this->apiLevelErrorHandler->handle($body);
                    break;
            }

            // The error branches above end in the api-level error handler, which throws only when the
            // body carries an api-level error. A gateway or proxy answer such as {"message":"Bad gateway"}
            // passes through it, and there is no Response to return.
            if (!$response instanceof Response) {
                throw new TransportException(
                    sprintf('unexpected response from portal: HTTP %d, method «%s»', $apiCallResponse->getStatusCode(), $apiMethod),
                    $apiCallResponse->getStatusCode()
                );
            }
        } catch (TransportExceptionInterface|DecodingExceptionInterface $exception) {
            // catch Symfony HTTP client transport and response decoding exceptions
            $message = ExceptionContextSanitizer::redactMessage($exception->getMessage());
            $this->logger->error(
                'call.transportException',
                [
                    'class' => $exception::class,
                    'trace' => ExceptionContextSanitizer::sanitizeTrace($exception->getTrace()),
                    'message' => $message,
                ]
            );
            // The original cause may contain credentials in its message, trace args or previous chain.
            $exceptionClass = $exception instanceof DecodingExceptionInterface ? ResponseDecodingException::class : TransportException::class;
            throw new $exceptionClass(
                sprintf('transport error - %s, type %s', $message, $exception::class),
                $exception->getCode(),
                previous: null
            );
        } catch (BaseException $exception) {
            // rethrow known bitrix24 php sdk exception
            throw $exception;
        } catch (\Throwable $exception) {
            $message = ExceptionContextSanitizer::redactMessage($exception->getMessage());
            $this->logger->error(
                'call.unknownException',
                [
                    'message' => $message,
                    'class' => $exception::class,
                    'trace' => ExceptionContextSanitizer::sanitizeTrace($exception->getTrace()),
                ]
            );
            // Do not reintroduce the unsafe cause through exception chaining.
            throw new BaseException(sprintf('unknown error - %s', $message), $exception->getCode(), previous: null);
        }

        $this->logger->debug('call.finish');

        return $response;
    }

    #[\Override]
    public function getApiClient(): ApiClientInterface
    {
        return $this->apiClient;
    }
}
