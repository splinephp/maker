<?php

declare(strict_types=1);

namespace Spline\Maker\Util;

use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\PrettyPrinter\Standard;

/**
 * @see       https://github.com/symfony/maker-bundle
 *
 * @copyright Fabien Potencier <fabien@symfony.com>
 * @license   https://opensource.org/licenses/MIT
 */
final class PrettyPrinter extends Standard
{
    /**
     * Source indented with tabs is seen as indent level 1, so new lines would
     * get a single space. Level 1 becomes 4; deeper levels build on that
     * first indent, so 5, 9, etc. do not occur in the code we generate.
     */
    protected function setIndentLevel(int $level): void
    {
        if (1 === $level) {
            $level = 4;
        }

        parent::setIndentLevel($level);
    }

    /**
     * Prints "getFoo(): string" instead of "getFoo() : string".
     */
    protected function pStmt_ClassMethod(ClassMethod $node): string
    {
        $classMethod = parent::pStmt_ClassMethod($node);

        if ($node->returnType) {
            $classMethod = str_replace(') :', '):', $classMethod);
        }

        return $classMethod;
    }
}
