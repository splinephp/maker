<?php

namespace Spline\Maker\Tests\Unit\Util;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Util\CliOutputHelper;

/**
 * @author Jesse Rushlow <jr@rushlow.dev>
 */
#[CoversClass(CliOutputHelper::class)]
class CliOutputHelperTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('SYMFONY_CLI_BINARY_NAME');
        putenv('SYMFONY_CLI_VERSION');
    }

    public function testTheScriptThatRunsIsNamed(): void
    {
        self::assertSame('php '.__FILE__, CliOutputHelper::getCommandPrefix(__FILE__));
        self::assertSame('php bin/console', CliOutputHelper::getCommandPrefix('/no/such/script'));
    }

    public function testCorrectCommandPrefixReturnedWhenUsingSymfonyBinary(): void
    {
        self::assertSame('php bin/console', CliOutputHelper::getCommandPrefix('/no/such/script'));

        putenv('SYMFONY_CLI_BINARY_NAME=symfony');
        putenv('SYMFONY_CLI_VERSION=0.0.0');

        self::assertSame('symfony console', CliOutputHelper::getCommandPrefix());
    }
}
