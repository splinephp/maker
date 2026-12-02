<?php

declare(strict_types=1);

namespace Spline\Maker\Util;

/**
 * Converts fully qualified class names into sorted use statements for templates.
 *
 * @author    Jesse Rushlow <jr@rushlow.dev>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 *
 * @internal
 */
final class UseStatementGenerator implements \Stringable
{
    /**
     * An entry like [\Some\Class::class => 'XYZ'] imports with an alias
     * ("use Some\Class as XYZ;"); aliased and plain entries can be mixed.
     *
     * @param array<int|string, string|array<string, string>> $classesToBeImported
     */
    public function __construct(
        private array $classesToBeImported,
    ) {
    }

    public function __toString(): string
    {
        $transformed = [];
        $aliases = [];

        foreach ($this->classesToBeImported as $key => $class) {
            if (\is_array($class)) {
                $aliasClass = key($class);

                if (null === $aliasClass) {
                    continue;
                }

                $aliases[$aliasClass] = $class[$aliasClass];
                $class = (string) $aliasClass;
            }

            $transformedClass = str_replace('\\', ' ', $class);
            if (!\in_array($transformedClass, $transformed, true)) {
                $transformed[$key] = $transformedClass;
            }
        }

        asort($transformed);

        $statements = '';

        foreach ($transformed as $key => $class) {
            $importedClass = $this->classesToBeImported[$key];

            if (!\is_array($importedClass)) {
                $statements .= \sprintf("use %s;\n", $importedClass);
                continue;
            }

            $aliasClass = key($importedClass);
            $statements .= \sprintf("use %s as %s;\n", $aliasClass, $aliases[$aliasClass]);
        }

        return $statements;
    }

    /**
     * @param string|string[]|array<string, string> $className
     */
    public function addUseStatement(array|string $className): void
    {
        if (\is_array($className)) {
            $this->classesToBeImported = array_merge($this->classesToBeImported, $className);

            return;
        }

        if (\in_array($className, $this->classesToBeImported, true)) {
            return;
        }

        $this->classesToBeImported[] = $className;
    }
}
