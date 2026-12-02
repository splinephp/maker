<?php

declare(strict_types=1);

namespace Spline\Maker\Util\ClassSource\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\FieldMapping;

/**
 * @author    Jesse Rushlow <jr@rushlow.dev>
 *
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 *
 * @internal
 */
final class ClassProperty
{
    /**
     * The value the property holds until another one is set: a scalar, the case
     * of an enum, or "now" for a date, which the constructor then creates.
     */
    public mixed $defaultValue = null;

    /**
     * @param list<string>         $comments
     * @param array<string, mixed> $options
     */
    public function __construct(
        public string $propertyName,
        public string $type,
        public array $comments = [],
        public ?int $length = null,
        public ?bool $id = null,
        public ?bool $nullable = null,
        public array $options = [],
        public ?int $precision = null,
        public ?int $scale = null,
        public bool $needsTypeHint = true,
        public bool $unique = false,
        public ?string $enumType = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        $attributes = [];

        if ($this->needsTypeHint) {
            $attributes['type'] = $this->type;
        }

        if (!empty($this->options)) {
            $attributes['options'] = $this->options;
        }

        if ($this->unique) {
            $attributes['unique'] = true;
        }

        // without an explicit type, Doctrine infers the enum from the property type,
        // which it cannot do when that property is an array of enums
        if ($this->enumType && ($this->needsTypeHint || Types::JSON === $this->type)) {
            $attributes['enumType'] = $this->enumType;
        }

        foreach (['length', 'id', 'nullable', 'precision', 'scale'] as $property) {
            if (null === $this->$property) {
                continue;
            }

            $attributes[$property] = $this->$property;
        }

        return $attributes;
    }

    public static function createFromObject(FieldMapping $data): self
    {
        return new self(
            propertyName: $data->fieldName,
            type: $data->type,
            length: $data->length,
            id: $data->id ?? false,
            nullable: $data->nullable ?? false,
            options: $data->options ?? [],
            precision: $data->precision,
            scale: $data->scale,
            unique: $data->unique ?? false,
            enumType: $data->enumType,
        );
    }
}
