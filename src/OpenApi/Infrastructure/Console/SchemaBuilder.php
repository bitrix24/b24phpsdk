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

namespace Bitrix24\SDK\OpenApi\Infrastructure\Console;

use Bitrix24\SDK\Infrastructure\Console\Commands\SplashScreen;
use Bitrix24\SDK\Services\ServiceBuilderFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(
    name: 'b24-dev:build-schema',
    // this short description is shown when running "php bin/console list"
    description: 'Build OpenAPI schema',
    // this is shown when running the command with the "--help" option
    help: 'This command builds OpenAPI schema for Bitrix24 API.',
)]
class SchemaBuilder
{
    protected const string WEBHOOK = 'webhook';

    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly SplashScreen $splashScreen,
        protected LoggerInterface $logger,
        private readonly ?ServiceBuilderFactory $factory = null,
    ) {
    }

    public function __invoke(
        InputInterface $input,
        OutputInterface $output,
        #[Option]
        #[\SensitiveParameter] string $webhook = self::WEBHOOK,
    ): int {
        $style = new SymfonyStyle($input, $output);
        try {
            $style->writeln($this->splashScreen::get());
            $style->writeln('Building OpenAPI schema...');

            $sb = $this->factory?->initFromWebhook($webhook) ?? ServiceBuilderFactory::createServiceBuilderFromWebhook($webhook);
            $payload = $sb->getMainScope()->documentation()->getSchema()->getPayload();

            $document = json_decode($payload, false, flags: JSON_THROW_ON_ERROR);
            $paths = $document->paths ?? null;
            $schemaPath = $paths->{'/rest.documentation.openapi'} ?? null;
            if ($schemaPath === null && !isset($paths->{'/rest.documentation.index'})) {
                $schemaPath = $paths->{'/documentation'} ?? null;
            }

            if (!is_string($document->openapi ?? null) || !is_object($schemaPath)) {
                $style->error('Expected a full OpenAPI document. The existing snapshot was not replaced.');

                return Command::FAILURE;
            }

            // The portal includes the authenticated webhook URL in the server list.
            $document->servers = [];
            $snapshot = json_encode($document, JSON_THROW_ON_ERROR);
            $key = basename((string)parse_url($webhook, PHP_URL_PATH));
            if ($key === '' || str_contains($snapshot, $key)) {
                $style->error('The OpenAPI document could not be saved without exposing credentials.');

                return Command::FAILURE;
            }

            $this->filesystem->dumpFile('docs/open-api/openapi.json', $snapshot);
            $style->success('Schema built successfully into docs/open-api/openapi.json file');
        } catch (\Throwable $exception) {
            $this->logger->critical('SchemaBuilder.error', ['type' => $exception::class]);
            $style->error('Could not build the OpenAPI schema.');

            return Command::FAILURE;
        }
        return Command::SUCCESS;
    }
}
