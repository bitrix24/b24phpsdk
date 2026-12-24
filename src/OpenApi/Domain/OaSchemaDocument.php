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

namespace Bitrix24\SDK\OpenApi\Domain;

use JsonException;
use RuntimeException;
use stdClass;

/** Structural checks shared by snapshot generation and method coverage. */
final class OaSchemaDocument
{
    public const string LOCAL_FILE = 'var/open-api/openapi.json';

    public static function defaultFile(): string
    {
        return is_file(self::LOCAL_FILE) ? self::LOCAL_FILE : 'docs/open-api/openapi.json';
    }

    /**
     * @throws JsonException
     * @throws RuntimeException
     */
    public static function decode(string $payload): stdClass
    {
        $document = json_decode($payload, false, flags: JSON_THROW_ON_ERROR);
        $paths = $document->paths ?? null;
        if (!$document instanceof stdClass
            || !is_string($document->openapi ?? null)
            || !preg_match('/^3\.[0-9]+\.[0-9]+$/D', $document->openapi)
            || !self::hasText($document->info->title ?? null)
            || !self::hasText($document->info->version ?? null)
            || !$paths instanceof stdClass
        ) {
            throw new RuntimeException('Invalid OpenAPI document.');
        }

        // A REST catalog page may itself contain the full schema route.
        $externalUrl = $document->externalDocs->url ?? '';
        $legacyRoute = isset($paths->{'/documentation'}) && !isset($paths->{'/rest.documentation.index'});
        if (!is_string($externalUrl) || str_contains($externalUrl, 'rest.documentation.config')
            || (!isset($paths->{'/rest.documentation.openapi'}) && !$legacyRoute)
        ) {
            throw new RuntimeException('Expected the full Bitrix24 OpenAPI document.');
        }

        foreach (get_object_vars($paths) as $path => $item) {
            // Bitrix24 emits POST for every method and an optional GET for some methods.
            if (!is_string($path) || !preg_match('~^/[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*$~D', $path)
                || !$item instanceof stdClass || !isset($item->post)
                || property_exists($item, '$ref')
            ) {
                throw new RuntimeException('Invalid OpenAPI path item.');
            }

            self::validateResponses($item->post->responses ?? null, $path === '/batch');
            if (property_exists($item, 'get')) {
                self::validateResponses($item->get->responses ?? null);
            }
        }

        return $document;
    }

    private static function validateResponses(mixed $responses, bool $batch = false): void
    {
        // Older portals publish an empty list only for the batch operation.
        if ($batch && $responses === []) {
            return;
        }

        if (!$responses instanceof stdClass || get_object_vars($responses) === []) {
            throw new RuntimeException('Missing OpenAPI operation responses.');
        }

        foreach (get_object_vars($responses) as $code => $response) {
            // Some older note methods describe only the response content.
            $content = $response->content ?? null;
            $hasContent = $content instanceof stdClass && get_object_vars($content) !== [];
            if (!preg_match('/^(?:[1-5](?:[0-9]{2}|XX)|default)$/D', (string)$code)
                || !$response instanceof stdClass
                || (!self::hasText($response->description ?? null) && !$hasContent)
            ) {
                throw new RuntimeException('Invalid OpenAPI operation response.');
            }
        }
    }

    private static function hasText(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
