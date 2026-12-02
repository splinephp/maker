<?php

declare(strict_types=1);

namespace Spline\Maker\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata as OrmClassMetadata;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Spline\Maker\Util\ClassNameDetails;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * @author    Fabien Potencier <fabien@symfony.com>
 * @author    Ryan Weaver <ryan@knpuniversity.com>
 * @author    Sadicov Vladimir <sadikoff@gmail.com>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 */
final class DoctrineHelper
{
    public function __construct(
        private string $entityNamespace,
        private EntityManagerInterface $entityManager,
    ) {
        $this->entityNamespace = trim($entityNamespace, '\\');
    }

    public function getConnection(): Connection
    {
        return $this->entityManager->getConnection();
    }

    public function getEntityNamespace(): string
    {
        return $this->entityNamespace;
    }

    /**
     * @return list<string>
     */
    public function getEntitiesForAutocomplete(): array
    {
        $entities = [];

        foreach ($this->getMappedClassNames() as $classname) {
            $entityClassDetails = new ClassNameDetails($classname, $this->entityNamespace);
            $entities[] = $entityClassDetails->getRelativeName();
        }

        sort($entities);

        return $entities;
    }

    /**
     * The metadata of one entity, or of every entity in a namespace; only the
     * classes asked for are loaded.
     *
     * @return array<class-string, OrmClassMetadata<object>>|OrmClassMetadata<object>
     */
    public function getMetadata(?string $classOrNamespace = null): array|ClassMetadata
    {
        if (null !== $classOrNamespace && null !== $metadata = $this->findClassMetadata($classOrNamespace)) {
            return $metadata;
        }

        $namespace = null === $classOrNamespace ? null : trim($classOrNamespace, '\\').'\\';
        $cmf = $this->entityManager->getMetadataFactory();
        $metadata = [];

        foreach ($this->getMappedClassNames() as $className) {
            // a namespace holds the classes below it, not those whose names merely start the same
            if (null === $namespace || str_starts_with($className, $namespace)) {
                $metadata[$className] = $cmf->getMetadataFor($className);
            }
        }

        return $metadata;
    }

    /**
     * The primary key column a join column to the class must reference, when
     * it is not Doctrine's default "id"; null for a new class or a composite key.
     */
    public function getReferencedColumnName(string $className): ?string
    {
        $metadata = $this->findClassMetadata($className);

        if (null === $metadata || 1 !== \count($metadata->getIdentifierFieldNames())) {
            return null;
        }

        $column = $metadata->getSingleIdentifierColumnName();

        return 'id' === $column ? null : $column;
    }

    /**
     * The classes the mapping driver lists, without loading their metadata.
     *
     * @return list<class-string>
     */
    private function getMappedClassNames(): array
    {
        return array_values(array_unique(
            $this->entityManager->getConfiguration()->getMetadataDriverImpl()?->getAllClassNames() ?? []
        ));
    }

    /**
     * The metadata of the class, or null when it does not exist or is not mapped.
     *
     * @return OrmClassMetadata<object>|null
     */
    private function findClassMetadata(string $className): ?OrmClassMetadata
    {
        $className = ltrim($className, '\\');
        $cmf = $this->entityManager->getMetadataFactory();

        if (!class_exists($className) || $cmf->isTransient($className)) {
            return null;
        }

        return $cmf->getMetadataFor($className);
    }

    /**
     * @param string $className a class name; the class need not exist yet, since
     *                          a new entity is named before it is generated
     */
    public function getPotentialTableName(string $className): string
    {
        $namingStrategy = $this->entityManager->getConfiguration()->getNamingStrategy();

        return $namingStrategy->classToTableName($className);
    }

    public function isKeyword(string $name): bool
    {
        return self::isReservedKeyword($this->entityManager->getConnection()->getDatabasePlatform(), $name);
    }

    /**
     * Whether the name is a reserved keyword of the database platform.
     */
    public static function isReservedKeyword(AbstractPlatform $platform, string $name): bool
    {
        // the lists are deprecated since DBAL 4.3 with no replacement yet:
        // silence that one deprecation for the duration of the call
        $previousHandler = set_error_handler(static function (int $type, string $message, string $file, int $line) use (&$previousHandler): bool {
            if (\E_USER_DEPRECATED === $type && str_contains($message, 'https://github.com/doctrine/dbal/pull/6607')) {
                return true;
            }

            return null !== $previousHandler && (bool) $previousHandler($type, $message, $file, $line);
        });

        try {
            return $platform->getReservedKeywordsList()->isKeyword($name);
        } finally {
            restore_error_handler();
        }
    }

    public static function getTypeConstant(string $columnType): ?string
    {
        $reflection = new \ReflectionClass(Types::class);
        $constants = array_flip($reflection->getConstants());

        if (!isset($constants[$columnType])) {
            return null;
        }

        return \sprintf('Types::%s', $constants[$columnType]);
    }

    /**
     * Whether Doctrine infers this column type from the property type, making an
     * explicit type redundant.
     *
     * See ClassMetadata::validateAndCompleteTypedFieldMapping() and DefaultTypedFieldMapper.
     */
    public static function canColumnTypeBeInferredByPropertyType(string $columnType, string $propertyType): bool
    {
        return match ($propertyType) {
            '\\'.\DateInterval::class => Types::DATEINTERVAL === $columnType,
            '\\'.\DateTime::class => Types::DATETIME_MUTABLE === $columnType,
            '\\'.\DateTimeImmutable::class => Types::DATETIME_IMMUTABLE === $columnType,
            'array' => Types::JSON === $columnType,
            'bool' => Types::BOOLEAN === $columnType,
            'float' => Types::FLOAT === $columnType,
            'int' => Types::INTEGER === $columnType,
            'string' => Types::STRING === $columnType,
            default => false,
        };
    }

    public static function getPropertyTypeForColumn(string $columnType): ?string
    {
        $propertyType = match ($columnType) {
            Types::STRING, Types::TEXT, Types::GUID, Types::BIGINT, Types::DECIMAL => 'string',
            'array', 'simple_array', Types::JSON, 'jsonb' => 'array',
            Types::BOOLEAN => 'bool',
            Types::INTEGER, Types::SMALLINT => 'int',
            Types::FLOAT => 'float',
            Types::DATETIME_MUTABLE, Types::DATETIMETZ_MUTABLE, Types::DATE_MUTABLE, Types::TIME_MUTABLE => '\\'.\DateTime::class,
            Types::DATETIME_IMMUTABLE, Types::DATETIMETZ_IMMUTABLE, Types::DATE_IMMUTABLE, Types::TIME_IMMUTABLE => '\\'.\DateTimeImmutable::class,
            Types::DATEINTERVAL => '\\'.\DateInterval::class,
            'object' => 'object',
            'uuid' => '\\'.Uuid::class,
            'ulid' => '\\'.Ulid::class,
            default => null,
        };

        if (null !== $propertyType || !($registry = Type::getTypeRegistry())->has($columnType)) {
            return $propertyType;
        }

        // infer the property type from the DBAL type's convertToPHPValue() return type
        $returnType = (new \ReflectionClass(($registry->get($columnType))::class))
            ->getMethod('convertToPHPValue')->getReturnType();

        // union and intersection types are not supported
        if (!$returnType instanceof \ReflectionNamedType) {
            return null;
        }

        return $returnType->isBuiltin() ? $returnType->getName() : '\\'.$returnType->getName();
    }
}
