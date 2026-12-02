<?php

declare(strict_types=1);

namespace Spline\Maker\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityRepository;
use Spline\Maker\Generator;
use Spline\Maker\Str;
use Spline\Maker\Util\ClassNameDetails;
use Spline\Maker\Util\UseStatementGenerator;
use Symfony\Component\Uid\Uuid;

/**
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 */
final class EntityClassGenerator
{
    public function __construct(
        private Generator $generator,
        private DoctrineHelper $doctrineHelper,
    ) {
    }

    /**
     * @param string|null $tableName the table, when it is not the one Doctrine names after the class
     */
    public function generateEntityClass(ClassNameDetails $entityClassDetails, bool $generateRepositoryClass = true, ?string $tableName = null): string
    {
        // always append the suffix: an entity named "Repository" (or "FooRepository")
        // would otherwise get a repository class of the same short name
        $repoClassDetails = $this->generator->createClassNameDetails(
            $entityClassDetails->getRelativeName().'Repository',
            'Repository\\',
            'Repository'
        );

        $entityFullName = $entityClassDetails->getFullName();

        // This generates a new entity: one that already exists is extended by
        // MakeEntity instead, never generated over.
        if (class_exists($entityFullName)) {
            throw new \InvalidArgumentException(\sprintf('Entity class "%s" already exists.', $entityFullName));
        }

        $tableName ??= $this->doctrineHelper->getPotentialTableName($entityFullName);
        $isKeyword = $this->doctrineHelper->isKeyword($tableName);

        $useStatements = new UseStatementGenerator([
            $repoClassDetails->getFullName(),
            ['Doctrine\\ORM\\Mapping' => 'ORM'],
            Types::class,
            Uuid::class,
        ]);

        $entityPath = $this->generator->generateClass(
            $entityClassDetails->getFullName(),
            'doctrine/Entity.tpl.php',
            [
                'use_statements' => $useStatements,
                'repository_class_name' => $repoClassDetails->getShortName(),
                // Doctrine names the table after the class: only another name, or one that
                // must be quoted, needs the attribute
                'should_render_table' => $isKeyword || $tableName !== $this->doctrineHelper->getPotentialTableName($entityFullName),
                'should_escape_table_name' => $isKeyword,
                'table_name' => $tableName,
            ]
        );

        if ($generateRepositoryClass) {
            $this->generateRepositoryClass(
                $repoClassDetails->getFullName(),
                $entityClassDetails->getFullName(),
            );
        }

        return $entityPath;
    }

    public function generateRepositoryClass(string $repositoryClass, string $entityClass): void
    {
        $shortEntityClass = Str::getShortClassName($entityClass);
        $entityAlias = strtolower($shortEntityClass[0]);

        $useStatements = new UseStatementGenerator([
            $entityClass,
            EntityRepository::class,
        ]);

        $this->generator->generateClass(
            $repositoryClass,
            'doctrine/Repository.tpl.php',
            [
                'use_statements' => $useStatements,
                'entity_class_name' => $shortEntityClass,
                'entity_alias' => $entityAlias,
            ]
        );
    }
}
