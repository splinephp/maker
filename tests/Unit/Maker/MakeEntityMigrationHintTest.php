<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Maker;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Maker\MakeEntity;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

/**
 * The hint after make:entity only names a migration command the console has.
 */
#[CoversClass(MakeEntity::class)]
final class MakeEntityMigrationHintTest extends TestCase
{
    private function migrationCommand(string ...$commands): ?string
    {
        $application = new Application();
        foreach ($commands as $name) {
            $application->addCommand(new Command($name));
        }
        $command = new Command('make:entity');
        $application->addCommand($command);

        // the hint needs none of the maker's services
        $maker = (new \ReflectionClass(MakeEntity::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(MakeEntity::class, 'command'))->setValue($maker, $command);

        $hint = (new \ReflectionMethod(MakeEntity::class, 'getMigrationCommand'))->invoke($maker);
        \assert(null === $hint || \is_string($hint));

        return $hint;
    }

    public function testAConsoleWithoutMigrationsGetsNoCommand(): void
    {
        $this->assertNull($this->migrationCommand());
    }

    public function testDoctrineMigrationsIsNamed(): void
    {
        $this->assertStringEndsWith(' migrations:diff', (string) $this->migrationCommand('migrations:diff'));
    }

    public function testLaravelDoctrineIsNamed(): void
    {
        $this->assertStringEndsWith(' doctrine:migrations:diff', (string) $this->migrationCommand('doctrine:migrations:diff'));
    }
}
