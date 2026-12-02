<?php

declare(strict_types=1);

namespace Spline\Maker;

use Spline\Maker\Exception\RuntimeCommandException;
use Spline\Maker\Util\ClassNameDetails;
use Spline\Maker\Util\ClassSource\Model\ClassData;
use Spline\Maker\Util\TemplateComponentGenerator;

/**
 * @author    Javier Eguiluz <javier.eguiluz@gmail.com>
 * @author    Ryan Weaver <weaverryan@gmail.com>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 */
class Generator
{
    /** @var array<string, array<string, mixed>> */
    private array $pendingOperations = [];

    /** @var list<string> */
    private array $generatedFiles = [];

    public function __construct(
        private FileManager $fileManager,
        private string $namespacePrefix,
        private ?TemplateComponentGenerator $templateComponentGenerator = null,
    ) {
        $this->namespacePrefix = trim($namespacePrefix, '\\');
    }

    /**
     * Generate a new file for a class from a template.
     *
     * @param string               $className    The fully-qualified class name
     * @param string               $templateName Template name in Resources/skeleton to use
     * @param array<string, mixed> $variables    Variables to pass to the template
     *
     * @return string The path where the file will be created
     *
     * @throws \Exception
     */
    public function generateClass(string $className, string $templateName, array $variables = []): string
    {
        if (\array_key_exists('class_data', $variables) && $variables['class_data'] instanceof ClassData) {
            if (null === $this->templateComponentGenerator) {
                throw new \LogicException('A TemplateComponentGenerator is required to generate a class from class_data.');
            }

            $classData = $this->templateComponentGenerator->configureClass($variables['class_data']);
            $className = $classData->getFullClassName();
        }

        $targetPath = $this->fileManager->getRelativePathForFutureClass($className);

        if (null === $targetPath) {
            throw new \LogicException(\sprintf('Could not determine where to locate the new class "%s": no PSR-4 autoload entry in composer.json covers the "%s" namespace. Use a namespace that one covers, such as the one of your entities.', $className, Str::getNamespace($className)));
        }

        $variables = array_merge($variables, [
            'class_name' => Str::getShortClassName($className),
            'namespace' => Str::getNamespace($className),
        ]);

        $this->addOperation($targetPath, $templateName, $variables);

        return $targetPath;
    }

    /**
     * Generate a normal file from a template.
     *
     * @param array<string, mixed> $variables
     *
     * @return void
     *
     * @throws \Exception
     */
    public function generateFile(string $targetPath, string $templateName, array $variables = [])
    {
        $this->addOperation($targetPath, $templateName, $variables);
    }

    /**
     * @return void
     */
    public function dumpFile(string $targetPath, string $contents)
    {
        $this->pendingOperations[$targetPath] = [
            'contents' => $contents,
        ];
    }

    public function getFileContentsForPendingOperation(string $targetPath): string
    {
        if (!isset($this->pendingOperations[$targetPath])) {
            throw new RuntimeCommandException(\sprintf('File "%s" is not in the Generator\'s pending operations', $targetPath));
        }

        $templatePath = $this->pendingOperations[$targetPath]['template'];
        $parameters = $this->pendingOperations[$targetPath]['variables'];

        $templateParameters = array_merge($parameters, [
            'relative_path' => $this->fileManager->relativizePath($targetPath),
        ]);

        return $this->fileManager->parseTemplate($templatePath, $templateParameters);
    }

    /**
     * Creates a helper object to get data about a class name.
     *
     * Examples:
     *
     *      // App\Entity\FeaturedProduct
     *      $gen->createClassNameDetails('FeaturedProduct', 'Entity');
     *      $gen->createClassNameDetails('featured product', 'Entity');
     *
     *      // App\Controller\FooController
     *      $gen->createClassNameDetails('foo', 'Controller', 'Controller');
     *
     *      // App\Controller\Foo\AdminController
     *      $gen->createClassNameDetails('Foo\\Admin', 'Controller', 'Controller');
     *
     *      // App\Security\Voter\CoolVoter
     *      $gen->createClassNameDetails('Cool', 'Security\Voter', 'Voter');
     *
     *      // Full class names can also be passed. Imagine the user has an autoload
     *      // rule where Cool\Stuff lives in a "lib/" directory
     *      // Cool\Stuff\BalloonController
     *      $gen->createClassNameDetails('Cool\\Stuff\\Balloon', 'Controller', 'Controller');
     *
     * @param string $name            The short "name" that will be turned into the class name
     * @param string $namespacePrefix Recommended namespace where this class should live, but *without* the "App\\" part
     * @param string $suffix          Optional suffix to guarantee is on the end of the class
     */
    public function createClassNameDetails(string $name, string $namespacePrefix, string $suffix = '', string $validationErrorMessage = ''): ClassNameDetails
    {
        $name = Validator::normalizeClassName($name);
        $fullNamespacePrefix = $this->namespacePrefix.'\\'.$namespacePrefix;
        if ('\\' === $name[0]) {
            // already absolute: keep it, minus the leading \
            $className = substr($name, 1);
        } else {
            $className = Str::asClassName($name, $suffix);

            // Only a name carrying a namespace can be the class the user means. A bare one is a
            // short name to prefix, even when a class of the same name exists, as "Directory"
            // and "Locale" do.
            if (!str_contains($name, '\\') || !$this->isExistingProjectClass($className)) {
                $className = rtrim($fullNamespacePrefix, '\\').'\\'.$className;
            }
        }

        Validator::validateClassName($className, $validationErrorMessage);

        // a class outside the namespace prefix takes its PSR-4 prefix instead
        if (!str_starts_with($className, $fullNamespacePrefix)) {
            $fullNamespacePrefix = $this->fileManager->getNamespacePrefixForClass($className);
        }

        return new ClassNameDetails($className, $fullNamespacePrefix, $suffix);
    }

    /**
     * Whether the class exists and belongs to the project, as opposed to a dependency or to PHP
     * itself: the generator writes to the file it resolves, and it has no business editing those.
     */
    private function isExistingProjectClass(string $className): bool
    {
        if (!class_exists($className)) {
            return false;
        }

        $fileName = (new \ReflectionClass($className))->getFileName();

        return false !== $fileName && !$this->fileManager->isPathInVendor($fileName);
    }

    public function getRootDirectory(): string
    {
        return $this->fileManager->getRootDirectory();
    }

    public function hasPendingOperations(): bool
    {
        return !empty($this->pendingOperations);
    }

    /**
     * Writes all pending file changes to disk.
     *
     * @return void
     */
    public function writeChanges()
    {
        foreach ($this->pendingOperations as $targetPath => $templateData) {
            $this->generatedFiles[] = $targetPath;

            if (isset($templateData['contents'])) {
                $this->fileManager->dumpFile($targetPath, $templateData['contents']);

                continue;
            }

            $this->fileManager->dumpFile(
                $targetPath,
                $this->getFileContentsForPendingOperation($targetPath)
            );
        }

        $this->pendingOperations = [];
    }

    public function getRootNamespace(): string
    {
        return $this->namespacePrefix;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function generateController(string $controllerClassName, string $controllerTemplatePath, array $parameters = []): string
    {
        return $this->generateClass(
            $controllerClassName,
            $controllerTemplatePath,
            $parameters +
            [
                'generator' => $this->templateComponentGenerator,
            ]
        );
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return void
     *
     * @throws \Exception
     */
    public function generateTemplate(string $targetPath, string $templateName, array $variables = [])
    {
        $this->generateFile(
            $this->fileManager->getPathForTemplate($targetPath),
            $templateName,
            $variables
        );
    }

    /**
     * Paths of the files written so far, as passed to the generator (class paths are relative to the project root).
     *
     * @return list<string>
     */
    public function getGeneratedFiles(): array
    {
        return $this->generatedFiles;
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws \Exception
     */
    private function addOperation(string $targetPath, string $templateName, array $variables): void
    {
        if ($this->fileManager->fileExists($targetPath)) {
            throw new RuntimeCommandException(\sprintf('The file "%s" can\'t be generated because it already exists.', $this->fileManager->relativizePath($targetPath)));
        }

        $variables['relative_path'] = $this->fileManager->relativizePath($targetPath);

        $templatePath = $templateName;
        if (!file_exists($templatePath)) {
            $templatePath = __DIR__.'/Resources/skeleton/'.$templateName;

            if (!file_exists($templatePath)) {
                throw new \Exception(\sprintf('Cannot find template "%s"', $templateName));
            }
        }

        $this->pendingOperations[$targetPath] = [
            'template' => $templatePath,
            'variables' => $variables,
        ];
    }
}
