<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Maker;

use Doctrine\DBAL\Schema\DefaultExpression\CurrentTimestamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Exception\RuntimeCommandException;
use Spline\Maker\Maker\MakeEntity;
use Spline\Maker\Tests\Unit\Maker\Fixtures\PostStatus;
use Spline\Maker\Util\ClassSource\Model\ClassProperty;

/**
 * The answer to "Default value" becomes the value of the property and the default of the column.
 */
#[CoversClass(MakeEntity::class)]
final class MakeEntityDefaultValueTest extends TestCase
{
    private function setDefaultValue(ClassProperty $property, string $value): void
    {
        // the parsing needs none of the maker's services
        $maker = (new \ReflectionClass(MakeEntity::class))->newInstanceWithoutConstructor();

        (new \ReflectionMethod(MakeEntity::class, 'setDefaultValue'))->invoke($maker, $property, $value);
    }

    /**
     * @return iterable<string, array{ClassProperty, string, mixed}>
     */
    public static function validValues(): iterable
    {
        yield 'boolean' => [new ClassProperty(propertyName: 'isSeen', type: 'boolean'), 'false', false];
        yield 'integer' => [new ClassProperty(propertyName: 'stock', type: 'integer'), '12', 12];
        yield 'float' => [new ClassProperty(propertyName: 'ratio', type: 'float'), '1.5', 1.5];
        yield 'decimal is a string' => [new ClassProperty(propertyName: 'price', type: 'decimal'), '9.95', '9.95'];
        yield 'string' => [new ClassProperty(propertyName: 'locale', type: 'string'), 'fr', 'fr'];
        yield 'quoted empty string' => [new ClassProperty(propertyName: 'note', type: 'string'), '""', ''];
        yield 'enum case' => [new ClassProperty(propertyName: 'status', type: 'string', enumType: PostStatus::class), 'DRAFT', PostStatus::DRAFT];
    }

    #[DataProvider('validValues')]
    public function testAValueSetsThePropertyAndTheColumn(ClassProperty $property, string $value, mixed $expected): void
    {
        $this->setDefaultValue($property, $value);

        $this->assertSame($expected, $property->defaultValue);
        $this->assertSame($expected, $property->options['default']);
    }

    public function testNowIsCreatedByTheConstructorAndTheDatabase(): void
    {
        $property = new ClassProperty(propertyName: 'createdAt', type: 'datetime_immutable');

        $this->setDefaultValue($property, 'now');

        $this->assertSame('now', $property->defaultValue);
        $this->assertInstanceOf(CurrentTimestamp::class, $property->options['default']);
    }

    /**
     * @return iterable<string, array{ClassProperty, string, string}>
     */
    public static function invalidValues(): iterable
    {
        yield 'boolean' => [new ClassProperty(propertyName: 'isSeen', type: 'boolean'), 'yes', 'expected "true" or "false"'];
        yield 'integer' => [new ClassProperty(propertyName: 'stock', type: 'integer'), '1.5', 'expected an integer'];
        yield 'date other than now' => [new ClassProperty(propertyName: 'createdAt', type: 'datetime_immutable'), 'tomorrow', 'expected "now"'];
        yield 'unknown enum case' => [new ClassProperty(propertyName: 'status', type: 'string', enumType: PostStatus::class), 'DELETED', 'expected a case of'];
        yield 'type without default' => [new ClassProperty(propertyName: 'data', type: 'json'), '[]', 'cannot have a default value'];
    }

    #[DataProvider('invalidValues')]
    public function testAnInvalidValueIsRefused(ClassProperty $property, string $value, string $message): void
    {
        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage($message);

        $this->setDefaultValue($property, $value);
    }
}
