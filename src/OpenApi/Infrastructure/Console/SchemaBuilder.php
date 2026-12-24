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

use Bitrix24\SDK\Infrastructure\Console\Commands\Metadata\DevWebhookResolver;
use Bitrix24\SDK\Infrastructure\Console\Commands\SplashScreen;
use Bitrix24\SDK\OpenApi\Domain\OaSchemaDocument;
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
        #[\SensitiveParameter] ?string $webhook = null,
    ): int {
        $style = new SymfonyStyle($input, $output);
        try {
            $style->writeln($this->splashScreen::get());
            $style->writeln('Building OpenAPI schema...');

            $webhook = DevWebhookResolver::resolveForCoverage($webhook);
            $sb = $this->factory?->initFromWebhook($webhook) ?? ServiceBuilderFactory::createServiceBuilderFromWebhook($webhook);
            $payload = $sb->getMainScope()->documentation()->getSchema()->getPayload();

            $document = OaSchemaDocument::decode($payload);
            unset($payload);

            // The portal includes the authenticated webhook URL in the server list.
            $document->servers = [];
            $snapshot = json_encode($document, JSON_THROW_ON_ERROR);
            unset($document);
            $key = basename((string)parse_url($webhook, PHP_URL_PATH));
            if ($key === '' || str_contains($snapshot, $key)) {
                $style->error('The OpenAPI document could not be saved without exposing credentials.');

                return Command::FAILURE;
            }

            // Portal-specific field definitions must stay outside the tracked reference schema.
            $this->filesystem->mkdir(dirname(OaSchemaDocument::LOCAL_FILE), 0700);
            $this->filesystem->dumpFile(OaSchemaDocument::LOCAL_FILE, $snapshot);
            $style->success('Saved the local OpenAPI snapshot to ' . OaSchemaDocument::LOCAL_FILE);
        } catch (\Throwable $exception) {
            $this->logger->critical('SchemaBuilder.error', ['type' => $exception::class]);
            $style->error('Could not build the OpenAPI schema.');

            return Command::FAILURE;
        }
        return Command::SUCCESS;
    }
}
