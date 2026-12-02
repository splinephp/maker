<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Util\ClassSource;

use Doctrine\ORM\Mapping\FieldMapping;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Util\ClassSource\Model\ClassProperty;

#[CoversClass(ClassProperty::class)]
class ClassPropertyTest extends TestCase
{
    public function testGetAttributesWithDefaults(): void
    {
        $property = new ClassProperty('title', 'string');

        $this->assertSame(['type' => 'string'], $property->getAttributes());
    }

    public function testGetAttributesWithoutTypeHint(): void
    {
        $property = new ClassProperty('title', 'string', needsTypeHint: false);

        $this->assertSame([], $property->getAttributes());
    }

    public function testGetAttributesWithAllOptions(): void
    {
        $property = new ClassProperty(
            propertyName: 'price',
            type: 'decimal',
            length: 32,
            id: true,
            nullable: false,
            options: ['unsigned' => true],
            precision: 10,
            scale: 2,
            unique: true,
            enumType: 'App\\Enum\\Status',
        );

        $this->assertSame([
            'type' => 'decimal',
            'options' => ['unsigned' => true],
            'unique' => true,
            'enumType' => 'App\\Enum\\Status',
            'length' => 32,
            'id' => true,
            'nullable' => false,
            'precision' => 10,
            'scale' => 2,
        ], $property->getAttributes());
    }

    public function testCreateFromFieldMapping(): void
    {
        $mapping = new FieldMapping('string', 'title', 'title');
        $mapping->length = 100;
        $mapping->nullable = true;
        $mapping->unique = true;

        $property = ClassProperty::createFromObject($mapping);

        $this->assertSame('title', $property->propertyName);
        $this->assertSame('string', $property->type);
        $this->assertSame(100, $property->length);
        $this->assertFalse($property->id);
        $this->assertTrue($property->nullable);
        $this->assertTrue($property->unique);
        $this->assertNull($property->enumType);
    }
}
