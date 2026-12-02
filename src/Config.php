<?php

declare(strict_types=1);

namespace Spline\Maker;

use Doctrine\ORM\EntityManagerInterface;

/**
 * The settings `vendor/bin/maker` reads from a project's `maker.php`.
 *
 * The file returns an array. Only `entity_manager` is required: the entity
 * manager itself, or a callable that builds it (Doctrine only connects to the
 * database when a query runs, so building one is cheap):
 *
 *     return [
 *         'entity_manager' => fn () => require __DIR__.'/config/entity-manager.php',
 *         'namespace' => 'App',
 *     ];
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class Config
{
    /** @var EntityManagerInterface|\Closure(): mixed */
    private EntityManagerInterface|\Closure $entityManager;

    /**
     * @param EntityManagerInterface|callable(): mixed $entityManager the entity manager, or a callable building it
     */
    public function __construct(
        EntityManagerInterface|callable $entityManager,
        public readonly string $projectDir,
        public readonly string $namespace = 'App',
        public readonly ?string $phpCsFixer = null,
        public readonly ?string $linkFormat = null,
    ) {
        $this->entityManager = $entityManager instanceof EntityManagerInterface
            ? $entityManager
            : \Closure::fromCallable($entityManager);
    }

    /**
     * @throws \InvalidArgumentException when the file is missing or returns something unusable
     */
    public static function fromFile(string $file): self
    {
        if (!is_file($file)) {
            throw new \InvalidArgumentException(\sprintf('No maker.php found at "%s". Create one that returns [\'entity_manager\' => ...], or pass --config=path.', $file));
        }

        $settings = (static fn (): mixed => require $file)();

        if (!\is_array($settings)) {
            throw new \InvalidArgumentException(\sprintf('"%s" must return an array of settings, %s returned.', $file, get_debug_type($settings)));
        }

        $entityManager = $settings['entity_manager'] ?? null;
        if (!$entityManager instanceof EntityManagerInterface && !\is_callable($entityManager)) {
            throw new \InvalidArgumentException(\sprintf('"%s" must set "entity_manager" to a Doctrine EntityManagerInterface or a callable returning one.', $file));
        }

        foreach (['namespace', 'project_dir', 'php_cs_fixer', 'link_format'] as $key) {
            if (isset($settings[$key]) && !\is_string($settings[$key])) {
                throw new \InvalidArgumentException(\sprintf('"%s": "%s" must be a string.', $file, $key));
            }
        }

        return new self(
            $entityManager,
            $settings['project_dir'] ?? \dirname((string) realpath($file)),
            $settings['namespace'] ?? 'App',
            $settings['php_cs_fixer'] ?? null,
            $settings['link_format'] ?? null,
        );
    }

    /**
     * @throws \UnexpectedValueException when a callable does not return an entity manager
     */
    public function entityManager(): EntityManagerInterface
    {
        if ($this->entityManager instanceof EntityManagerInterface) {
            return $this->entityManager;
        }

        $entityManager = ($this->entityManager)();
        if (!$entityManager instanceof EntityManagerInterface) {
            throw new \UnexpectedValueException(\sprintf('The "entity_manager" callable must return a Doctrine EntityManagerInterface, %s returned.', get_debug_type($entityManager)));
        }

        return $this->entityManager = $entityManager;
    }
}
