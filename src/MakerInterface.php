<?php

declare(strict_types=1);

namespace Spline\Maker;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @author    Ryan Weaver <ryan@knpuniversity.com>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 */
interface MakerInterface
{
    /**
     * The command name, e.g. make:report.
     */
    public static function getCommandName(): string;

    /**
     * The one-line description shown in the command list.
     */
    public static function getCommandDescription(): string;

    /**
     * Every argument is asked for interactively unless passed to
     * $inputConfig->setArgumentAsNonInteractive().
     */
    public function configureCommand(Command $command, InputConfiguration $inputConfig): void;

    /**
     * Runs after the missing arguments have been asked for; ask anything else here.
     */
    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void;

    /**
     * Generates the code; call $generator->writeChanges() before returning.
     */
    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void;
}
