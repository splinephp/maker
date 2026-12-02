<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Config;
use Spline\Maker\MakerFactory;

#[CoversClass(Config::class)]
#[CoversClass(MakerFactory::class)]
final class ConfigTest extends TestCase
{
    private const FIXTURES = __DIR__.'/fixtures/config';

    private static int $built = 0;

    /** Builds a plain Doctrine entity manager — no framework involved. */
    public static function entityManager(): EntityManagerInterface
    {
        ++self::$built;
        // Configured by hand rather than through ORMSetup, which needs a cache
        // library: a project without symfony/cache wires Doctrine this way.
        $config = new Configuration();
        $config->setMetadataDriverImpl(new AttributeDriver([]));
        $config->enableNativeLazyObjects(true);

        return new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config);
    }

    protected function setUp(): void
    {
        self::$built = 0;
    }

    public function testReadsSettingsAndDefaultsTheProjectDirToTheConfigFolder(): void
    {
        $config = Config::fromFile(self::FIXTURES.'/valid.php');

        $this->assertSame('Acme\\Shop', $config->namespace);
        $this->assertSame('vscode', $config->linkFormat);
        $this->assertNull($config->phpCsFixer);
        $this->assertSame(realpath(self::FIXTURES), $config->projectDir);
    }

    public function testACallableEntityManagerIsBuiltOnceAndOnlyWhenAsked(): void
    {
        $config = Config::fromFile(self::FIXTURES.'/valid.php');
        $this->assertSame(0, self::$built, 'reading the file must not build the entity manager');

        $first = $config->entityManager();
        $this->assertSame($first, $config->entityManager());
        $this->assertSame(1, self::$built);
    }

    public function testAMissingFileExplainsWhatToCreate(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No maker.php found');

        Config::fromFile(self::FIXTURES.'/does-not-exist.php');
    }

    public function testTheFileMustReturnAnArray(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must return an array of settings, string returned');

        Config::fromFile(self::FIXTURES.'/not-array.php');
    }

    public function testTheEntityManagerIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must set "entity_manager"');

        Config::fromFile(self::FIXTURES.'/no-entity-manager.php');
    }

    public function testACallableMustReturnAnEntityManager(): void
    {
        $config = Config::fromFile(self::FIXTURES.'/bad-callable.php');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('must return a Doctrine EntityManagerInterface, stdClass returned');

        $config->entityManager();
    }

    public function testTheFactoryBuildsMakeEntityFromAPlainEntityManager(): void
    {
        $classLoader = require __DIR__.'/../../vendor/autoload.php';

        $command = MakerFactory::createEntityCommand(self::entityManager(), $classLoader, sys_get_temp_dir(), 'Acme\\Shop');

        $this->assertSame('make:entity', $command->getName());
        $this->assertSame('Create or update a Doctrine entity class', $command->getDescription());
    }
}
