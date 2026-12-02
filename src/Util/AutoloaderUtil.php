<?php

declare(strict_types=1);

namespace Spline\Maker\Util;

use Composer\Autoload\ClassLoader;

/**
 * @author    Ryan Weaver <weaverryan@gmail.com>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 *
 * @internal
 */
class AutoloaderUtil
{
    public function __construct(
        private ClassLoader $classLoader,
    ) {
    }

    /**
     * The file path Composer's autoload rules give a new class, or null if none match.
     *
     * @throws \Exception
     */
    public function getPathForFutureClass(string $className): ?string
    {
        $classLoader = $this->getClassLoader();

        // same order as Composer: PSR-4, PSR-0, then the fallback directories
        foreach ($classLoader->getPrefixesPsr4() as $prefix => $paths) {
            if (str_starts_with($className, $prefix)) {
                return $paths[0].'/'.str_replace('\\', '/', substr($className, \strlen($prefix))).'.php';
            }
        }

        foreach ($classLoader->getPrefixes() as $prefix => $paths) {
            if (str_starts_with($className, $prefix)) {
                return $paths[0].'/'.str_replace('\\', '/', $className).'.php';
            }
        }

        if ($classLoader->getFallbackDirsPsr4()) {
            return $classLoader->getFallbackDirsPsr4()[0].'/'.str_replace('\\', '/', $className).'.php';
        }

        if ($classLoader->getFallbackDirs()) {
            return $classLoader->getFallbackDirs()[0].'/'.str_replace('\\', '/', $className).'.php';
        }

        return null;
    }

    public function getNamespacePrefixForClass(string $className): string
    {
        foreach ($this->getClassLoader()->getPrefixesPsr4() as $prefix => $paths) {
            if (str_starts_with($className, $prefix)) {
                return $prefix;
            }
        }

        return '';
    }

    /**
     * Whether a PSR-4 or PSR-0 prefix covers the namespace.
     */
    public function isNamespaceConfiguredToAutoload(string $namespace): bool
    {
        $namespace = trim($namespace, '\\').'\\';
        $classLoader = $this->getClassLoader();

        foreach ($classLoader->getPrefixesPsr4() as $prefix => $paths) {
            if (str_starts_with($namespace, $prefix)) {
                return true;
            }
        }

        foreach ($classLoader->getPrefixes() as $prefix => $paths) {
            if (str_starts_with($namespace, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function getClassLoader(): ClassLoader
    {
        return $this->classLoader;
    }
}
