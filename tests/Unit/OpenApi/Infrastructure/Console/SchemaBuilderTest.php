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

    public function testFetchesFullDocumentAndRemovesWebhookBeforeWriting(): void
    {
        $schema = '{"openapi":"3.0.0","paths":{"/rest.documentation.openapi":{"post":{}}},"servers":[{"url":"https://example.invalid/rest/api/1/fixture-only/"}]}';
        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->expects(self::once())->method('dumpFile')->with(
            'docs/open-api/openapi.json',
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
        $schema = '{"openapi":"3.0.0","paths":{"/documentation":{"post":{}},"/main.eventlog.list":{"post":{}}}}';

        self::assertSame(Command::SUCCESS, $this->build($schema, $filesystem));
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
        yield 'malformed JSON' => ['{'];
        yield 'empty index' => ['{"openapi":"3.0.0","paths":{}}'];
        yield 'catalog only' => ['{"openapi":"3.0.0","paths":{"/rest.documentation.index":{}}}'];
        yield 'index alias' => ['{"openapi":"3.0.0","paths":{"/rest.documentation.index":{},"/documentation":{}}}'];
        yield 'invalid path item' => ['{"openapi":"3.0.0","paths":{"/rest.documentation.openapi":false}}'];
        yield 'credential outside servers' => ['{"openapi":"3.0.0","paths":{"/rest.documentation.openapi":{}},"info":{"description":"fixture-only"}}'];
    }

    private function build(string $payload, Filesystem $filesystem): int
    {
        $http = $this->createStub(ResponseInterface::class);
        $http->method('getContent')->willReturn($payload);
        $response = $this->createStub(Response::class);
        $response->method('getHttpResponse')->willReturn($http);
        $core = $this->createMock(CoreInterface::class);
        $core->expects(self::once())->method('call')->with('rest.documentation.openapi', [], ApiVersion::v3)->willReturn($response);
        $factory = $this->createStub(ServiceBuilderFactory::class);
        $factory->method('initFromWebhook')->willReturn(new ServiceBuilder(
            $core,
            $this->createStub(BatchOperationsInterface::class),
            $this->createStub(BulkItemsReaderInterface::class),
            new NullLogger()
        ));
        $command = new SchemaBuilder($filesystem, new SplashScreen(), new NullLogger(), $factory);
        $output = new BufferedOutput();
        $status = $command(new ArrayInput([]), $output, self::WEBHOOK);
        self::assertStringNotContainsString('fixture-only', $output->fetch());

        return $status;
    }
}
