<?php

declare(strict_types=1);

namespace Spline\Maker\Util;

/**
 * Builds command hints the way the user ran the console: through the Symfony
 * CLI, or the PHP script they started (bin/console, artisan, vendor/bin/maker).
 *
 * For additional context with Symfony CLI EnvVars, see
 * https://github.com/symfony-cli/symfony-cli/pull/231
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
final class CliOutputHelper
{
    /**
     * EnvVars exposed by Symfony's CLI.
     */
    public const ENV_VERSION = 'SYMFONY_CLI_VERSION';
    public const ENV_BIN_NAME = 'SYMFONY_CLI_BINARY_NAME';  // e.g. "symfony"

    /**
     * "symfony console" through the Symfony CLI, otherwise "php" and the script that
     * is running, e.g. "php vendor/bin/maker"; "php bin/console" when that is unknown.
     *
     * @param string|null $script the script to name; null for the one PHP started
     */
    public static function getCommandPrefix(?string $script = null): string
    {
        $binaryNameEnvVar = getenv(self::ENV_BIN_NAME);

        if (false !== $binaryNameEnvVar && false !== getenv(self::ENV_VERSION)) {
            return \sprintf('%s console', $binaryNameEnvVar);
        }

        $script ??= \is_string($_SERVER['argv'][0] ?? null) ? $_SERVER['argv'][0] : null;

        return null !== $script && is_file($script) ? 'php '.$script : 'php bin/console';
    }
}
