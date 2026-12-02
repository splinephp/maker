<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Doctrine;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\OraclePlatform;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Doctrine\DoctrineHelper;
use Spline\Maker\Tests\Unit\Doctrine\Fixtures\Blog\Post;
use Spline\Maker\Tests\Unit\Doctrine\Fixtures\BlogPost;
use Spline\Maker\Tests\Unit\Doctrine\Fixtures\Brand;
use Spline\Maker\Tests\Unit\Doctrine\Fixtures\NotAnEntity;

#[CoversClass(DoctrineHelper::class)]
class DoctrineHelperTest extends TestCase
{
    #[DataProvider('getTypeConstantTests')]
    public function testCanColumnTypeBeInferredByPropertyType(string $columnType, string $propertyType, bool $expected): void
    {
        $this->assertSame($expected, DoctrineHelper::canColumnTypeBeInferredByPropertyType($columnType, $propertyType));
    }

    public static function getTypeConstantTests(): \Generator
    {
        yield 'non_matching' => [Types::TEXT, 'string', false];
        yield 'yes_matching' => [Types::STRING, 'string', true];
        yield 'json_is_inferred_from_array' => [Types::JSON, 'array', true];
        yield 'jsonb_is_not_inferred_from_array' => ['jsonb', 'array', false];
    }

    #[DataProvider('getIsReservedKeywordTests')]
    public function testIsReservedKeyword(string $name, bool $expected): void
    {
        $this->assertSame($expected, DoctrineHelper::isReservedKeyword(new OraclePlatform(), $name));
    }

    public static function getIsReservedKeywordTests(): \Generator
    {
        yield 'reserved_keyword' => ['select', true];
        yield 'reserved_keyword_uppercase' => ['SELECT', true];
        yield 'regular_name' => ['product', false];
    }

    public function testIsReservedKeywordDoesNotLeakTheDeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_USER_DEPRECATED);

        try {
            DoctrineHelper::isReservedKeyword(new OraclePlatform(), 'select');
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], array_filter($deprecations, static fn (string $m): bool => str_contains($m, 'doctrine/dbal/pull/6607')));
    }

    #[DataProvider('getPropertyTypeForColumnTests')]
    public function testGetPropertyTypeForColumn(string $columnType, ?string $expectedPropertyType): void
    {
        $this->assertSame($expectedPropertyType, DoctrineHelper::getPropertyTypeForColumn($columnType));
    }

    public static function getPropertyTypeForColumnTests(): \Generator
    {
        yield 'unknown_type' => ['foo', null];
        yield 'string' => [Types::STRING, 'string'];
        yield 'json' => [Types::JSON, 'array'];
        yield 'jsonb' => ['jsonb', 'array'];
        yield 'simple_array' => ['simple_array', 'array'];
        yield 'datetime' => [Types::DATETIME_MUTABLE, '\\DateTime'];
        yield 'datetime_immutable' => [Types::DATETIME_IMMUTABLE, '\\DateTimeImmutable'];
    }

    private function helper(): DoctrineHelper
    {
        $config = new Configuration();
        $config->setMetadataDriverImpl(new AttributeDriver([__DIR__.'/Fixtures']));
        $config->enableNativeLazyObjects(true);
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);

        return new DoctrineHelper('Spline\\Maker\\Tests\\Unit\\Doctrine\\Fixtures', new EntityManager($connection, $config));
    }

    public function testListsTheEntitiesWithoutLoadingTheirMetadata(): void
    {
        $helper = $this->helper();

        $this->assertSame(['BlogPost', 'Blog\\Post', 'Brand'], $helper->getEntitiesForAutocomplete());
        $this->assertSame([], $this->loadedMetadata($helper));
    }

    public function testLoadsTheMetadataOfOneEntityAlone(): void
    {
        $helper = $this->helper();

        $metadata = $helper->getMetadata(Post::class);

        $this->assertInstanceOf(ClassMetadata::class, $metadata);
        $this->assertSame(Post::class, $metadata->getName());
        $this->assertSame([Post::class], $this->loadedMetadata($helper));
    }

    public function testANamespaceHoldsOnlyTheClassesBelowIt(): void
    {
        $metadata = $this->helper()->getMetadata('Spline\\Maker\\Tests\\Unit\\Doctrine\\Fixtures\\Blog');

        $this->assertIsArray($metadata);
        $this->assertSame([Post::class], array_keys($metadata));
    }

    public function testAClassThatIsNotMappedHasNoMetadata(): void
    {
        $this->assertSame([], $this->helper()->getMetadata(NotAnEntity::class));
        $this->assertArrayHasKey(BlogPost::class, (array) $this->helper()->getMetadata());
    }

    /**
     * @return list<string>
     */
    private function loadedMetadata(DoctrineHelper $helper): array
    {
        $entityManager = (new \ReflectionProperty(DoctrineHelper::class, 'entityManager'))->getValue($helper);
        \assert($entityManager instanceof EntityManager);

        return array_values(array_map(
            static fn (ClassMetadata $m): string => $m->getName(),
            $entityManager->getMetadataFactory()->getLoadedMetadata(),
        ));
    }

    public function testAJoinColumnReferencesAKeyColumnThatIsNotId(): void
    {
        $helper = $this->helper();

        $this->assertSame('idMarque', $helper->getReferencedColumnName(Brand::class));
        $this->assertNull($helper->getReferencedColumnName(Post::class), 'Doctrine\'s default "id" needs no attribute');
        $this->assertNull($helper->getReferencedColumnName('Spline\\Maker\\Tests\\Unit\\Doctrine\\Fixtures\\NotGeneratedYet'));
    }
}
