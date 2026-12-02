<?php

declare(strict_types=1);

namespace Spline\Maker;

use Composer\Autoload\ClassLoader;
use Doctrine\ORM\EntityManagerInterface;
use Spline\Maker\Command\MakerCommand;
use Spline\Maker\Doctrine\DoctrineHelper;
use Spline\Maker\Doctrine\EntityClassGenerator;
use Spline\Maker\Maker\MakeEntity;
use Spline\Maker\Util\AutoloaderUtil;
use Spline\Maker\Util\MakerFileLinkFormatter;
use Spline\Maker\Util\TemplateLinter;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Builds the maker commands for any project that uses Doctrine ORM.
 *
 * Nothing here depends on a framework: the commands are plain Symfony Console
 * commands, so they can be added to any Console application — a Spline
 * console runner, a Laravel or Slim CLI built on symfony/console, or the
 * standalone `vendor/bin/maker`.
 *
 *     $application->addCommand(MakerFactory::createEntityCommand($entityManager, $classLoader, __DIR__));
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class MakerFactory
{
    /**
     * @param EntityManagerInterface $entityManager the project's Doctrine entity manager
     * @param ClassLoader            $classLoader   Composer's class loader (`require 'vendor/autoload.php'` returns it)
     * @param string                 $projectDir    the project root; generated paths are resolved from the autoloader
     * @param string                 $rootNamespace the application's root namespace, e.g. "App"
     * @param string|null            $phpCsFixer    path to a php-cs-fixer binary to format generated files; null leaves them as generated
     * @param string|null            $linkFormat    an IDE name ("phpstorm", "vscode", ...) or a link pattern for clickable paths; null for file:// links
     */
    public static function createEntityCommand(
        EntityManagerInterface $entityManager,
        ClassLoader $classLoader,
        string $projectDir,
        string $rootNamespace = 'App',
        ?string $phpCsFixer = null,
        ?string $linkFormat = null,
    ): MakerCommand {
        if ('' === $projectDir) {
            throw new \InvalidArgumentException('The project directory must not be empty.');
        }

        $rootNamespace = trim($rootNamespace, '\\');

        $fileManager = new FileManager(
            new Filesystem(),
            new AutoloaderUtil($classLoader),
            new MakerFileLinkFormatter($linkFormat),
            $projectDir,
        );

        $generator = new Generator($fileManager, $rootNamespace.'\\');
        $doctrineHelper = new DoctrineHelper($rootNamespace.'\\Entity', $entityManager);
        $makeEntity = new MakeEntity($fileManager, $doctrineHelper, new EntityClassGenerator($generator, $doctrineHelper));

        return new MakerCommand($makeEntity, $fileManager, $generator, new TemplateLinter($phpCsFixer));
    }
}
