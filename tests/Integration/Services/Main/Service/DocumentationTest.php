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

namespace Bitrix24\SDK\Tests\Integration\Services\Main\Service;

use Bitrix24\SDK\Core\Exceptions\BaseException;
use Bitrix24\SDK\Core\Exceptions\TransportException;
use Bitrix24\SDK\OpenApi\Domain\OaSchemaDocument;
use Bitrix24\SDK\Services\Main\Service\Documentation;
use Bitrix24\SDK\Tests\Integration\Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(Documentation::class)]
class DocumentationTest extends TestCase
{
    private Documentation $documentation;

    /**
     * @throws BaseException
     * @throws TransportException
     */
    public function testGetSchema(): void
    {
        $documentationResult = $this->documentation->getSchema();

        $schema = OaSchemaDocument::decode($documentationResult->getPayload());
        self::assertNotEmpty(get_object_vars($schema->paths));
    }

    #[\Override]
    protected function setUp(): void
    {
        $this->documentation = Factory::getServiceBuilder()->getMainScope()->documentation();
    }
}