<?php

declare(strict_types=1);

namespace Spline\Maker\Command;

use Spline\Maker\ConsoleStyle;
use Spline\Maker\FileManager;
use Spline\Maker\Generator;
use Spline\Maker\InputConfiguration;
use Spline\Maker\MakerInterface;
use Spline\Maker\Util\TemplateLinter;
use Spline\Maker\Validator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @author    Maarten Thiebou
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class MakerCommand extends Command
{
    private InputConfiguration $inputConfig;
    private ConsoleStyle $io;

    public function __construct(
        private MakerInterface $maker,
        private FileManager $fileManager,
        private Generator $generator,
        private TemplateLinter $linter,
    ) {
        $this->inputConfig = new InputConfiguration();

        parent::__construct($this->maker->getCommandName());

        $this->setDescription($this->maker::getCommandDescription());
    }

    protected function configure(): void
    {
        $this->maker->configureCommand($this, $this->inputConfig);
    }

    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $this->io = new ConsoleStyle($input, $output);
        $this->fileManager->setIO($this->io);
    }

    protected function interact(InputInterface $input, OutputInterface $output): void
    {
        if (!$this->fileManager->isNamespaceConfiguredToAutoload($this->generator->getRootNamespace())) {
            $this->io->note([
                \sprintf('It looks like your app may be using a namespace other than "%s".', $this->generator->getRootNamespace()),
                'Set "namespace" in maker.php, or pass rootNamespace to MakerFactory::createEntityCommand(), and make sure composer.json autoloads it. See: https://github.com/splinephp/maker#using-it-on-its-own-vendorbinmaker',
            ]);
        }

        foreach ($this->getDefinition()->getArguments() as $argument) {
            if ($input->getArgument($argument->getName())) {
                continue;
            }

            if (\in_array($argument->getName(), $this->inputConfig->getNonInteractiveArguments(), true)) {
                continue;
            }

            $default = $argument->getDefault();
            $value = $this->io->ask(
                $argument->getDescription(),
                null === $default ? null : (is_scalar($default) ? (string) $default : null),
                Validator::notBlank(...)
            );
            $input->setArgument($argument->getName(), $value);
        }

        $this->maker->interact($input, $this->io, $this);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($output->isVerbose()) {
            $this->linter->writeLinterMessage($output);
        }

        $this->maker->generate($input, $this->io, $this->generator);

        // sanity check for custom makers
        if ($this->generator->hasPendingOperations()) {
            throw new \LogicException('Make sure to call the writeChanges() method on the generator.');
        }

        // the files are written by now: a formatting failure is worth a warning, not a failed command
        foreach ($this->linter->lintFiles($this->generator->getGeneratedFiles()) as $file => $error) {
            $this->io->warning(\sprintf('PHP-CS-Fixer could not format %s: %s', $file, $error));
        }

        return 0;
    }
}
