<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Doctrine;

use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Doctrine\DoctrineHelper;
use Spline\Maker\Doctrine\EntityClassGenerator;
use Spline\Maker\FileManager;
use Spline\Maker\Generator;
use Spline\Maker\Tests\Unit\ConfigTest;
use Spline\Maker\Util\AutoloaderUtil;
use Spline\Maker\Util\MakerFileLinkFormatter;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Generating a brand-new entity: the class does not exist yet, so the
 * generator must create it (and its repository) rather than refuse.
 */
#[CoversClass(EntityClassGenerator::class)]
final class EntityClassGeneratorTest extends TestCase
{
    /** @var non-empty-string */
    private string $dir;
    private string $namespace;
    private Generator $generatorForWrite;
    private EntityClassGenerator $entityGenerator;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/spline-maker-entity-'.bin2hex(random_bytes(4));
        mkdir($this->dir.'/src', 0o777, true);
        // A namespace no other test uses, so class_exists() starts out false.
        $this->namespace = 'GenTest'.bin2hex(random_bytes(4));
        $this->entityGenerator = $this->generator();
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->dir);
    }

    private function generator(): EntityClassGenerator
    {
        $loader = new ClassLoader();
        $loader->addPsr4($this->namespace.'\\', $this->dir.'/src/');
        $loader->register();

        $fileManager = new FileManager(new Filesystem(), new AutoloaderUtil($loader), new MakerFileLinkFormatter(), $this->dir);
        $generator = new Generator($fileManager, $this->namespace.'\\');
        $this->generatorForWrite = $generator;

        return new EntityClassGenerator($generator, new DoctrineHelper($this->namespace.'\\Entity', ConfigTest::entityManager()));
    }

    public function testANewEntityAndItsRepositoryAreGenerated(): void
    {
        $entityGenerator = $this->entityGenerator;
        $details = $this->generatorForWrite->createClassNameDetails('Product', 'Entity\\');

        $entityPath = $entityGenerator->generateEntityClass($details);
        $this->generatorForWrite->writeChanges();

        $this->assertFileExists($this->dir.'/src/Entity/Product.php');
        $this->assertFileExists($this->dir.'/src/Repository/ProductRepository.php');
        $this->assertStringEndsWith('src/Entity/Product.php', $entityPath);

        $entity = (string) file_get_contents($this->dir.'/src/Entity/Product.php');
        $this->assertStringContainsString('namespace '.$this->namespace.'\\Entity;', $entity);
        $this->assertStringContainsString('class Product', $entity);
        $this->assertStringContainsString('#[ORM\\Entity(repositoryClass: ProductRepository::class)]', $entity);

        // The loader cached the miss from before generation, as Composer's does,
        // so load the file the way MakeEntity does and check it is a valid class.
        require_once $this->dir.'/src/Entity/Product.php';
        $this->assertTrue(class_exists($this->namespace.'\\Entity\\Product', false), 'the generated file declares the class');
    }

    public function testAnExistingEntityIsNeverGeneratedOver(): void
    {
        $entityGenerator = $this->entityGenerator;
        $details = $this->generatorForWrite->createClassNameDetails('Product', 'Entity\\');
        $entityGenerator->generateEntityClass($details);
        $this->generatorForWrite->writeChanges();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('already exists');

        $this->generator()->generateEntityClass($details);
    }

    public function testAnEntityNamedRepositoryGetsARepositoryOfAnotherName(): void
    {
        $details = $this->generatorForWrite->createClassNameDetails('Repository', 'Entity\\');

        $this->entityGenerator->generateEntityClass($details);
        $this->generatorForWrite->writeChanges();

        $this->assertFileExists($this->dir.'/src/Repository/RepositoryRepository.php');
        $this->assertStringContainsString(
            '#[ORM\\Entity(repositoryClass: RepositoryRepository::class)]',
            (string) file_get_contents($this->dir.'/src/Entity/Repository.php'),
        );
    }

    private function generatedEntity(string $name, ?string $tableName = null): string
    {
        $details = $this->generatorForWrite->createClassNameDetails($name, 'Entity\\');
        $this->entityGenerator->generateEntityClass($details, tableName: $tableName);
        $this->generatorForWrite->writeChanges();

        return (string) file_get_contents($this->dir.'/src/Entity/'.$name.'.php');
    }

    public function testTheDefaultTableNeedsNoAttribute(): void
    {
        $this->assertStringNotContainsString('ORM\\Table', $this->generatedEntity('Product'));
    }

    public function testAnotherTableIsNamed(): void
    {
        $this->assertStringContainsString("#[ORM\\Table(name: 'products')]", $this->generatedEntity('Product', 'products'));
    }

    public function testAReservedTableNameIsQuoted(): void
    {
        $this->assertStringContainsString("#[ORM\\Table(name: '`Order`')]", $this->generatedEntity('Order'));
        $this->assertStringContainsString("#[ORM\\Table(name: 'orders')]", $this->generatedEntity('Purchase', 'orders'));
    }
}
