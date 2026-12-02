<?php

declare(strict_types=1);

namespace Spline\Maker\Util;

use Spline\Maker\Str;

/**
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 */
final class ClassNameDetails
{
    public function __construct(
        private string $fullClassName,
        private string $namespacePrefix,
        private ?string $suffix = null,
    ) {
        $this->namespacePrefix = trim($namespacePrefix, '\\');
    }

    public function getFullName(): string
    {
        return $this->fullClassName;
    }

    public function getShortName(): string
    {
        return Str::getShortClassName($this->fullClassName);
    }

    /**
     * The class name relative to the namespace prefix, as the user typed it
     * (prefix App\Entity: App\Entity\Admin\User => Admin\User).
     */
    public function getRelativeName(): string
    {
        return str_replace($this->namespacePrefix.'\\', '', $this->fullClassName);
    }

    public function getRelativeNameWithoutSuffix(): string
    {
        return Str::removeSuffix($this->getRelativeName(), $this->suffix ?? '');
    }
}
