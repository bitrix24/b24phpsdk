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

namespace Bitrix24\SDK\Tests\Unit\Filters\Types;

use Bitrix24\SDK\Core\Exceptions\InvalidArgumentException;
use Bitrix24\SDK\Filters\AbstractFilterBuilder;
use Bitrix24\SDK\Filters\Types\StringFieldConditionBuilder;
use Bitrix24\SDK\Services\Task\Service\TaskFilter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(StringFieldConditionBuilder::class)]
final class StringFieldConditionBuilderTest extends TestCase
{
    #[DataProvider('patterns')]
    public function testLikePreservesThePatternAndReturnsTheSameFilter(string $pattern): void
    {
        $filter = new class () extends AbstractFilterBuilder {};
        $city = new StringFieldConditionBuilder('address.city', $filter);

        self::assertSame($filter, $city->like($pattern));
        self::assertSame([['address.city', 'like', $pattern]], $filter->toArray());
    }

    public static function patterns(): iterable
    {
        yield 'prefix' => ['Бор%'];
        yield 'single character' => ['Б_р'];
        yield 'escaped wildcards' => ['100\%\_готово'];
        yield 'escaped backslash' => ['a\\\\b'];
        yield 'paired trailing backslashes' => ['Бор\\\\'];
        yield 'zero' => ['0'];
        yield 'whitespace' => [' '];
        yield 'field-specific length limit' => [str_repeat('а', 256)];
    }

    public function testLikeCombinesWithOtherConditionsInsideAnOrGroup(): void
    {
        $filter = new TaskFilter();
        $filter->id()->in([1, 2]);
        $filter->or(static function (TaskFilter $group): void {
            $group->title()->like('Отчёт%');
            $group->title()->eq('План');
        });

        self::assertSame([
            ['id', 'in', [1, 2]],
            ['logic' => 'or', 'conditions' => [
                ['title', 'like', 'Отчёт%'],
                ['title', '=', 'План'],
            ]],
        ], $filter->toArray());
    }

    #[DataProvider('invalidPatterns')]
    public function testLikeRejectsMalformedPatterns(string $pattern): void
    {
        $filter = new TaskFilter();
        $filter->id()->eq(7);

        $this->expectException(InvalidArgumentException::class);
        try {
            $filter->title()->like($pattern);
        } finally {
            self::assertSame([['id', '=', 7]], $filter->toArray());
        }
    }

    public static function invalidPatterns(): iterable
    {
        yield 'empty' => [''];
        yield 'single trailing backslash' => ['Бор\\'];
        yield 'odd trailing backslashes' => ['Бор'.str_repeat('\\', 3)];
    }
}
