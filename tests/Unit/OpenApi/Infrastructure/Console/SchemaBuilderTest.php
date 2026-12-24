<?php

/**
 * This file is part of the bitrix24-php-sdk package.
 *
 * For the full copyright and license information, please view the MIT-LICENSE.txt
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Bitrix24\SDK\Tests\Unit\OpenApi\Infrastructure\Console;

use Bitrix24\SDK\Core\Contracts\ApiVersion;
use Bitrix24\SDK\Core\Contracts\BatchOperationsInterface;
use Bitrix24\SDK\Core\Contracts\BulkItemsReaderInterface;
use Bitrix24\SDK\Core\Contracts\CoreInterface;
use Bitrix24\SDK\Core\Response\Response;
use Bitrix24\SDK\Infrastructure\Console\Commands\SplashScreen;
use Bitrix24\SDK\OpenApi\Infrastructure\Console\SchemaBuilder;
use Bitrix24\SDK\Services\ServiceBuilder;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class SchemaBuilderTest extends TestCase
{
    private const string WEBHOOK = 'https://example.invalid/rest/1/fixture-only/';
    private const string OPERATION = '{"post":{"responses":{"200":{"description":"OK"}}}}';

    private static function document(string $paths): string
    {
        return '{"openapi":"3.0.0","info":{"title":"Fixture","version":"1"},"paths":{' . $paths . '}}';
    }

    public function testFetchesFullDocumentAndRemovesWebhookBeforeWriting(): void
    {
        $schema = self::document('"/rest.documentation.openapi":' . self::OPERATION);
        $schema = substr($schema, 0, -1) . ',"servers":[{"url":"https://example.invalid/rest/api/1/fixture-only/"}]}';
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects(self::once())->method('dumpFile')->with(
            'var/open-api/openapi.json',
            self::callback(static function (string $snapshot): bool {
                self::assertStringNotContainsString('fixture-only', $snapshot);
                $document = json_decode($snapshot, false, flags: JSON_THROW_ON_ERROR);
                self::assertSame([], $document->servers);
                self::assertIsObject($document->paths->{'/rest.documentation.openapi'}->post);

                return true;
            })
        );

        self::assertSame(Command::SUCCESS, $this->build($schema, $filesystem));
    }

    public function testAcceptsAnOlderFullSchemaWithOnlyTheShortDocumentationRoute(): void
    {
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects(self::once())->method('dumpFile');
        $schema = self::document('"/documentation":' . self::OPERATION . ',"/main.eventlog.list":' . self::OPERATION);

        self::assertSame(Command::SUCCESS, $this->build($schema, $filesystem));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBuildsLargeCatalogWithinTheCliMemoryBudget(): void
    {
        ini_set('memory_limit', '256M');
        $paths = '"/rest.documentation.openapi":' . self::OPERATION;
        $operation = json_encode([
            'post' => [
                'responses' => ['200' => ['description' => 'OK']],
                'parameters' => array_fill(0, 12, ['name' => 'filter', 'in' => 'query', 'schema' => ['type' => 'string']]),
            ],
        ], JSON_THROW_ON_ERROR);
        for ($id = 1; $id <= 10000; ++$id) {
            $paths .= sprintf(',"/crm.smartprocess%d.list":%s', $id, $operation);
        }

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects(self::once())->method('dumpFile')->with(
            'var/open-api/openapi.json',
            self::callback(static fn (string $snapshot): bool => str_contains($snapshot, 'crm.smartprocess10000.list'))
        );
        self::assertSame(Command::SUCCESS, $this->build(self::document($paths), $filesystem));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testUsesEnvironmentWhenNoWebhookOptionIsPassed(): void
    {
        $_ENV['BITRIX24_WEBHOOK'] = self::WEBHOOK;
        $_ENV['BITRIX24_PHP_SDK_PLAYGROUND_WEBHOOK'] = 'https://other.invalid/rest/1/playground/';
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects(self::once())->method('dumpFile');
        $schema = self::document('"/rest.documentation.openapi":' . self::OPERATION);
        self::assertSame(Command::SUCCESS, $this->build($schema, $filesystem, null));
    }

    #[DataProvider('invalidDocuments')]
    public function testDoesNotOverwriteSnapshotOnInvalidResponse(string $schema): void
    {
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects(self::never())->method('dumpFile');

        self::assertSame(Command::FAILURE, $this->build($schema, $filesystem));
    }

    public static function invalidDocuments(): iterable
    {
        $path = '"/rest.documentation.openapi":' . self::OPERATION;
        yield 'malformed JSON' => ['{'];
        yield 'empty index' => [self::document('')];
        yield 'catalog only' => [self::document('"/rest.documentation.index":' . self::OPERATION)];
        yield 'index alias' => [self::document('"/rest.documentation.index":' . self::OPERATION . ',"/documentation":' . self::OPERATION)];
        yield 'invalid path item' => [self::document('"/rest.documentation.openapi":false')];
        yield 'empty version' => [str_replace('3.0.0', '', self::document($path))];
        yield 'empty path object' => [self::document('"/rest.documentation.openapi":{}')];
        yield 'boolean operation' => [self::document('"/rest.documentation.openapi":{"post":false}')];
        yield 'incomplete operation' => [self::document('"/rest.documentation.openapi":{"post":{}}')];
        yield 'invalid second path' => [self::document($path . ',"/crm.form.get":false')];
        yield 'credential outside servers' => [str_replace('Fixture', 'fixture-only', self::document($path))];
    }

    private function build(string $payload, Filesystem $filesystem, ?string $webhook = self::WEBHOOK): int
    {
        $http = $this->createStub(ResponseInterface::class);
        $http->method('getContent')->willReturn($payload);
        $response = $this->createStub(Response::class);
        $response->method('getHttpResponse')->willReturn($http);
        $core = $this->createMock(CoreInterface::class);
        $core->expects(self::once())->method('call')->with('rest.documentation.openapi', [], ApiVersion::v3)->willReturn($response);
        $factory = $this->createMock(ServiceBuilderFactory::class);
        $factory->expects(self::once())->method('initFromWebhook')->with(self::WEBHOOK)->willReturn(new ServiceBuilder(
            $core,
            $this->createStub(BatchOperationsInterface::class),
            $this->createStub(BulkItemsReaderInterface::class),
            new NullLogger()
        ));
        $command = new SchemaBuilder($filesystem, new SplashScreen(), new NullLogger(), $factory);
        $output = new BufferedOutput();
        $status = $command(new ArrayInput([]), $output, $webhook);
        self::assertStringNotContainsString('fixture-only', $output->fetch());

        return $status;
    }
}
