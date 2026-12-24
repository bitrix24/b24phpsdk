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

namespace Bitrix24\SDK\Infrastructure\Console\Commands\Metadata;

use InvalidArgumentException;

class DevWebhookResolver
{
    private const PLAYGROUND_WEBHOOK = 'BITRIX24_PHP_SDK_PLAYGROUND_WEBHOOK';
    private const WEBHOOK = 'BITRIX24_WEBHOOK';

    public function resolve(?string $explicitWebhook): string
    {
        $normalizedExplicitWebhook = trim((string)$explicitWebhook);
        if ($normalizedExplicitWebhook !== '') {
            return $normalizedExplicitWebhook;
        }

        foreach ([self::PLAYGROUND_WEBHOOK, self::WEBHOOK] as $envName) {
            $value = self::readEnvironmentVariable($envName);
            if ($value !== null) {
                return $value;
            }
        }

        throw new InvalidArgumentException(
            'Webhook is not configured. Pass --webhook or set BITRIX24_WEBHOOK in tests/.env.local'
        );
    }

    /** Coverage must target the selected portal even when a separate playground is configured. */
    public static function resolveForCoverage(#[\SensitiveParameter] ?string $explicitWebhook): string
    {
        $webhook = trim($explicitWebhook ?? self::readEnvironmentVariable(self::WEBHOOK) ?? '');
        // GNU Make preserves matching quotes from tests/.env.local on export.
        if ($explicitWebhook === null && strlen($webhook) >= 2 && in_array($webhook[0], ['"', "'"], true) && $webhook[0] === $webhook[-1]) {
            $webhook = substr($webhook, 1, -1);
        }

        if ($webhook === '') {
            throw new InvalidArgumentException('Set BITRIX24_WEBHOOK or pass --webhook.');
        }

        return $webhook;
    }

    private static function readEnvironmentVariable(string $envName): ?string
    {
        $value = $_ENV[$envName] ?? $_SERVER[$envName] ?? getenv($envName);
        if ($value === false) {
            return null;
        }

        $normalizedValue = trim((string)$value);

        return $normalizedValue === '' ? null : $normalizedValue;
    }
}
