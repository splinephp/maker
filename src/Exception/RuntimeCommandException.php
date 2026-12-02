<?php

declare(strict_types=1);

namespace Spline\Maker\Exception;

use Symfony\Component\Console\Exception\ExceptionInterface;

/**
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class RuntimeCommandException extends \RuntimeException implements ExceptionInterface
{
}
