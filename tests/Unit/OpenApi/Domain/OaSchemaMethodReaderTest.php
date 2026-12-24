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

namespace Bitrix24\SDK\Tests\Unit\OpenApi\Domain;

use Bitrix24\SDK\OpenApi\Domain\OaSchemaMethodReader;
use Bitrix24\SDK\OpenApi\Domain\OaToSdkMethodNormalizationPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

class OaSchemaMethodReaderTest extends TestCase
{
    private const array PATH_ITEM = ['post' => ['responses' => ['200' => ['description' => 'OK']]]];
    private const array DOCUMENT = [
        'openapi' => '3.0.0',
        'info' => ['title' => 'Bitrix24', 'version' => '1.0.0'],
        'paths' => ['/rest.documentation.openapi' => self::PATH_ITEM],
    ];

    #[Test]
    public function itDoesNotCountTheIndexAliasAsTheFullDocument(): void
    {
        $document = self::DOCUMENT;
        $document['paths']['/documentation'] = self::PATH_ITEM;
        $document['paths']['/rest.documentation.index'] = self::PATH_ITEM;
        self::assertSame(['rest.documentation.index', 'rest.documentation.openapi'], $this->read($document));
    }

    #[Test]
    public function itAcceptsLegacyDocumentationAndBatchResponses(): void
    {
        $document = self::DOCUMENT;
        $document['paths'] = [
            '/documentation' => self::PATH_ITEM,
            '/batch' => ['post' => ['responses' => []]],
            '/note.file.list' => ['post' => ['responses' => ['200' => ['content' => ['application/json' => (object)[]]]]]],
        ];

        self::assertSame(['batch', 'note.file.list', 'rest.documentation.openapi'], $this->read($document));
    }

    #[DataProvider('invalidDocuments')]
    public function testRejectsInvalidDocumentsBeforeReportingCoverage(array $changes): void
    {
        $this->expectException(RuntimeException::class);
        $this->read(array_replace(self::DOCUMENT, $changes));
    }

    public static function invalidDocuments(): iterable
    {
        yield 'empty version' => [['openapi' => '']];
        yield 'wrong version' => [['openapi' => '2.0.0']];
        yield 'incomplete info' => [['info' => ['title' => 'Example']]];
        yield 'blank title' => [['info' => ['title' => ' ', 'version' => '1']]];
        yield 'empty paths' => [['paths' => (object)[]]];
        yield 'array of paths' => [['paths' => [self::PATH_ITEM]]];
        yield 'module only' => [['paths' => ['/main.eventlog.list' => self::PATH_ITEM]]];
        yield 'index alias only' => [['paths' => ['/rest.documentation.index' => self::PATH_ITEM, '/documentation' => self::PATH_ITEM]]];
        yield 'paged catalog' => [['externalDocs' => ['url' => 'https://example.invalid/rest.documentation.config/']]];

        foreach ([
            'invalid path' => false,
            'no operation' => (object)[],
            'unsupported reference' => ['$ref' => '#/paths/missing'],
            'invalid operation' => ['post' => false],
            'missing responses' => ['post' => (object)[]],
            'empty responses' => ['post' => ['responses' => (object)[]]],
            'empty list outside batch' => ['post' => ['responses' => []]],
            'invalid response code' => ['post' => ['responses' => ['bad' => ['description' => 'OK']]]],
            'invalid response' => ['post' => ['responses' => ['200' => false]]],
            'empty response' => ['post' => ['responses' => ['200' => (object)[]]]],
            'second operation is invalid' => self::PATH_ITEM + ['get' => null],
        ] as $case => $item) {
            yield $case => [['paths' => self::DOCUMENT['paths'] + ['/crm.form.get' => $item]]];
        }
    }

    /** @return list<string> */
    private function read(array $document): array
    {
        $filesystem = new Filesystem();
        $reader = new OaSchemaMethodReader($filesystem, new OaToSdkMethodNormalizationPolicy());
        $file = $filesystem->tempnam(sys_get_temp_dir(), 'oa-');
        try {
            $filesystem->dumpFile($file, json_encode($document, JSON_THROW_ON_ERROR));

            return $reader->readMethodNames($file);
        } finally {
            $filesystem->remove($file);
        }
    }

    #[Test]
    public function itReadsAndNormalizesMethodsFromOpenApiSnapshot(): void
    {
        $oaSchemaMethodReader = new OaSchemaMethodReader(new Filesystem(), new OaToSdkMethodNormalizationPolicy());

        $methods = $oaSchemaMethodReader->readMethodNames(__DIR__ . '/Fixtures/openapi-methods.json');

        $this->assertSame([
            'main.eventlog.list',
            'rest.documentation.openapi',
            'tasks.task.get',
        ], $methods);
    }
}
