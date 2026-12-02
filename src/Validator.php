<?php

declare(strict_types=1);

namespace Spline\Maker;

use Doctrine\DBAL\Connection;
use Spline\Maker\Doctrine\DoctrineHelper;
use Spline\Maker\Exception\RuntimeCommandException;

/**
 * @author    Javier Eguiluz <javier.eguiluz@gmail.com>
 * @author    Ryan Weaver <weaverryan@gmail.com>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 *
 * @internal
 */
final class Validator
{
    public static function validateClassName(string $className, string $errorMessage = ''): string
    {
        // a leading backslash would give an empty first piece
        $pieces = explode('\\', ltrim($className, '\\'));
        $shortClassName = Str::getShortClassName($className);

        $reservedKeywords = ['__halt_compiler', 'abstract', 'and', 'array',
            'as', 'break', 'callable', 'case', 'catch', 'class',
            'clone', 'const', 'continue', 'declare', 'default', 'die', 'do',
            'echo', 'else', 'elseif', 'empty', 'enddeclare', 'endfor',
            'endforeach', 'endif', 'endswitch', 'endwhile', 'eval',
            'exit', 'extends', 'final', 'finally', 'fn', 'for', 'foreach', 'function',
            'global', 'goto', 'if', 'implements', 'include',
            'include_once', 'instanceof', 'insteadof', 'interface', 'isset',
            'list', 'match', 'namespace', 'new', 'or', 'print', 'private',
            'protected', 'public', 'readonly', 'require', 'require_once', 'return',
            'static', 'switch', 'throw', 'trait', 'try', 'unset',
            'use', 'var', 'while', 'xor', 'yield',
            'int', 'float', 'bool', 'string', 'true', 'false', 'null', 'void',
            'iterable', 'object', '__file__', '__line__', '__dir__', '__function__', '__class__',
            '__method__', '__namespace__', '__trait__', 'self', 'parent', 'collection',
        ];

        foreach ($pieces as $piece) {
            if (!mb_check_encoding($piece, 'UTF-8')) {
                $errorMessage = $errorMessage ?: \sprintf('"%s" is not a UTF-8-encoded string.', $piece);

                throw new RuntimeCommandException($errorMessage);
            }

            if (!preg_match('/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*$/', $piece)) {
                $errorMessage = $errorMessage ?: \sprintf('"%s" is not valid as a PHP class name (it must start with a letter or underscore, followed by any number of letters, numbers, or underscores)', $className);

                throw new RuntimeCommandException($errorMessage);
            }

            if (\in_array(strtolower($shortClassName), $reservedKeywords, true)) {
                throw new RuntimeCommandException(\sprintf('"%s" is a reserved keyword and thus cannot be used as class name in PHP.', $shortClassName));
            }
        }

        return $className;
    }

    public static function notBlank(?string $value = null): string
    {
        if (null === $value || '' === $value) {
            throw new RuntimeCommandException('This value cannot be blank.');
        }

        return $value;
    }

    public static function validateLength(int|string|null $length): int|string|null
    {
        if (!$length) {
            return $length;
        }

        $result = filter_var($length, \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if (false === $result) {
            throw new RuntimeCommandException(\sprintf('Invalid length "%s".', $length));
        }

        return $result;
    }

    public static function validatePrecision(int|string|null $precision): int|string|null
    {
        if (!$precision) {
            return $precision;
        }

        $result = filter_var($precision, \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65],
        ]);

        if (false === $result) {
            throw new RuntimeCommandException(\sprintf('Invalid precision "%s".', $precision));
        }

        return $result;
    }

    public static function validateScale(int|string|null $scale): int|string|null
    {
        if (!$scale) {
            return $scale;
        }

        $result = filter_var($scale, \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 30],
        ]);

        if (false === $result) {
            throw new RuntimeCommandException(\sprintf('Invalid scale "%s".', $scale));
        }

        return $result;
    }

    public static function validateBoolean(mixed $value): bool
    {
        if ('yes' == $value) {
            return true;
        }

        if ('no' == $value) {
            return false;
        }

        if (null === $valueAsBool = filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE)) {
            throw new RuntimeCommandException(\sprintf('Invalid bool value "%s".', $value));
        }

        return $valueAsBool;
    }

    public static function validatePropertyName(string $name): string
    {
        if (!Str::isValidPhpVariableName($name)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid PHP property name.', $name));
        }

        return $name;
    }

    /**
     * A table name: letters, digits and underscores, optionally prefixed by a schema ("app.user").
     */
    public static function validateTableName(?string $name): string
    {
        $name = self::notBlank($name);

        if (!preg_match('/^(?:[A-Za-z_][A-Za-z0-9_]*\.)?[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new RuntimeCommandException(\sprintf('"%s" is not a valid table name: use letters, digits and underscores.', $name));
        }

        return $name;
    }

    public static function validateDoctrineFieldName(string $name, Connection $connection): string
    {
        if (DoctrineHelper::isReservedKeyword($connection->getDatabasePlatform(), $name)) {
            throw new \InvalidArgumentException(\sprintf('Name "%s" is a reserved word.', $name));
        }

        self::validatePropertyName($name);

        return $name;
    }

    public static function validateEmailAddress(?string $email): string
    {
        if (null === $email || !filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeCommandException(\sprintf('"%s" is not a valid email address.', $email));
        }

        return $email;
    }

    /**
     * @param list<string> $entities
     */
    public static function existsOrNull(?string $className = null, array $entities = []): ?string
    {
        if (null !== $className) {
            self::validateClassName($className);

            if (str_starts_with($className, '\\')) {
                self::classExists($className);
            } else {
                self::entityExists($className, $entities);
            }
        }

        return $className;
    }

    /**
     * Collapses doubled backslashes, as typed by someone used to escaping them
     * in PHP strings: "App\\Entity\\Foo" is "App\Entity\Foo". Composer would load
     * the file for the doubled name without declaring that name, and loading it
     * again under the right one is then a fatal error.
     */
    public static function normalizeClassName(string $className): string
    {
        return (string) preg_replace('/\\\\{2,}/', '\\\\', trim($className));
    }

    public static function classExists(string $className, string $errorMessage = ''): string
    {
        $className = self::normalizeClassName(self::notBlank($className));

        if (!class_exists($className)) {
            $errorMessage = $errorMessage ?: \sprintf('Class "%s" doesn\'t exist; please enter an existing full class name.', $className);

            throw new RuntimeCommandException($errorMessage);
        }

        return $className;
    }

    /**
     * @param list<string> $entities
     */
    public static function entityExists(?string $className = null, array $entities = []): string
    {
        $className = self::normalizeClassName(self::notBlank($className));

        if (empty($entities)) {
            throw new RuntimeCommandException('There are no registered entities; please create an entity before using this command.');
        }

        if (str_starts_with($className, '\\')) {
            self::classExists($className, \sprintf('Entity "%s" doesn\'t exist; please enter an existing one or create a new one.', $className));
        }

        if (!\in_array($className, $entities) && !\in_array(ltrim($className, '\\'), $entities)) {
            throw new RuntimeCommandException(\sprintf('Entity "%s" doesn\'t exist; please enter an existing one or create a new one.', $className));
        }

        return $className;
    }

    public static function classDoesNotExist(string $className): string
    {
        self::notBlank($className);

        if (class_exists($className)) {
            throw new RuntimeCommandException(\sprintf('Class "%s" already exists.', $className));
        }

        return $className;
    }

    public static function classIsBackedEnum(string $backedEnum): string
    {
        $backedEnum = self::classExists($backedEnum);

        if (!isset(class_implements($backedEnum)[\BackedEnum::class])) {
            throw new RuntimeCommandException(\sprintf('The class "%s" is not a valid BackedEnum.', $backedEnum));
        }

        return $backedEnum;
    }
}
