<?php

declare(strict_types=1);

namespace Spline\Maker\Util;

use Spline\Maker\Exception\RuntimeCommandException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Runs PHP-CS-Fixer over the generated files. Without a binary it does
 * nothing, and the files stay as generated.
 *
 * @author    Jesse Rushlow <jr@rushlow.dev>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 *
 * @internal
 */
final class TemplateLinter
{
    /**
     * The command that runs PHP-CS-Fixer, e.g. [PHP_BINARY, 'vendor/bin/php-cs-fixer'];
     * empty when no binary is configured.
     *
     * @var list<string>
     */
    private array $command = [];

    /** The resolved PHP-CS-Fixer file or command, for messages. */
    private ?string $binaryPath = null;

    private ?string $configPath;

    /**
     * @param string|null $phpCsFixerBinaryPath a php-cs-fixer file or a command on the PATH; null to leave files as generated
     * @param string|null $phpCsFixerConfigPath a configuration file; null lets PHP-CS-Fixer find the project's own
     */
    public function __construct(?string $phpCsFixerBinaryPath = null, ?string $phpCsFixerConfigPath = null)
    {
        if (null !== $phpCsFixerBinaryPath) {
            $this->command = $this->resolveCommand($phpCsFixerBinaryPath);
            $this->binaryPath = $this->command[\count($this->command) - 1];
        }

        if (null !== $phpCsFixerConfigPath && !is_file($phpCsFixerConfigPath)) {
            throw new RuntimeCommandException(\sprintf('The PHP-CS-Fixer configuration "%s" does not exist.', $phpCsFixerConfigPath));
        }

        $this->configPath = $phpCsFixerConfigPath;
    }

    public function isEnabled(): bool
    {
        return [] !== $this->command;
    }

    /**
     * Formats the PHP files among the paths and skips the others.
     *
     * @param list<string> $templateFilePaths
     *
     * @return array<string, string> PHP-CS-Fixer's error output, keyed by the file it failed on
     */
    public function lintFiles(array $templateFilePaths): array
    {
        return $this->lintPhpTemplate(array_values(array_filter(
            $templateFilePaths,
            static fn (string $path): bool => str_ends_with($path, '.php'),
        )));
    }

    /**
     * @param string|list<string> $templateFilePath
     *
     * @return array<string, string> PHP-CS-Fixer's error output, keyed by the file it failed on
     */
    public function lintPhpTemplate(string|array $templateFilePath): array
    {
        if (!$this->isEnabled()) {
            return [];
        }

        $failures = [];

        foreach ((array) $templateFilePath as $filePath) {
            $arguments = [...$this->command, 'fix', '--using-cache=no'];

            if (null !== $this->configPath) {
                $arguments[] = '--config='.$this->configPath;
            }

            $arguments[] = $filePath;

            // PHP-CS-Fixer refuses to run on a PHP version newer than it knows unless told to
            $process = new Process($arguments, env: ['PHP_CS_FIXER_IGNORE_ENV' => '1']);
            $process->run();

            if (!$process->isSuccessful()) {
                $failures[$filePath] = trim($process->getErrorOutput()) ?: trim($process->getOutput());
            }
        }

        return $failures;
    }

    public function writeLinterMessage(OutputInterface $output): void
    {
        if (!$this->isEnabled()) {
            $output->writeln(['Generated files are not formatted: no PHP-CS-Fixer binary is configured.', '']);

            return;
        }

        $output->writeln([
            'Formatting generated files with:',
            \sprintf(
                'PHP-CS-Fixer (<info>%s</info>) & %s',
                $this->binaryPath,
                null === $this->configPath ? 'the project\'s configuration' : \sprintf('the configuration <info>%s</info>', $this->configPath),
            ),
            '',
        ]);
    }

    /**
     * @return list<string>
     */
    private function resolveCommand(string $binary): array
    {
        // a file, e.g. vendor/bin/php-cs-fixer or a .phar: run it with this PHP
        if (is_file($binary)) {
            return [\PHP_BINARY, $binary];
        }

        // otherwise a command on the PATH
        if (null !== $path = (new ExecutableFinder())->find($binary)) {
            return [$path];
        }

        throw new RuntimeCommandException(\sprintf('The PHP-CS-Fixer binary "%s" does not exist.', $binary));
    }
}
