<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Util;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Exception\RuntimeCommandException;
use Spline\Maker\Util\TemplateLinter;
use Symfony\Component\Console\Output\BufferedOutput;

#[CoversClass(TemplateLinter::class)]
class TemplateLinterTest extends TestCase
{
    private string $tmp;
    private string $fixerBinary;
    private string $config;

    public function setUp(): void
    {
        $this->tmp = sys_get_temp_dir().'/spline-linter-'.uniqid();
        mkdir($this->tmp, 0o777, true);

        $this->fixerBinary = dirname(__DIR__, 3).'/vendor/bin/php-cs-fixer';
        if (!is_file($this->fixerBinary)) {
            $this->markTestSkipped('php-cs-fixer binary not available');
        }

        $this->config = $this->tmp.'/fixer-config.php';
        file_put_contents(
            $this->config,
            "<?php\nreturn (new PhpCsFixer\\Config())->setUnsupportedPhpVersionAllowed(true)->setRules(['array_syntax' => ['syntax' => 'short']]);\n"
        );
    }

    public function tearDown(): void
    {
        foreach (glob($this->tmp.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->tmp);
    }

    public function testLintFilesFixesPhpFiles(): void
    {
        $file = $this->tmp.'/Messy.php';
        file_put_contents($file, "<?php\nclass Messy {\npublic function a(  ) {\nreturn array( );\n}\n}\n");
        $before = file_get_contents($file);

        $linter = new TemplateLinter($this->fixerBinary, $this->config);
        $linter->lintFiles([$file, $this->tmp.'/ignored.txt']);

        $this->assertNotSame($before, (string) file_get_contents($file));
        $this->assertStringContainsString('return [', (string) file_get_contents($file));
    }

    public function testLintPhpTemplateAcceptsSingleString(): void
    {
        $file = $this->tmp.'/Single.php';
        file_put_contents($file, "<?php\n\$a = array( );\n");

        (new TemplateLinter($this->fixerBinary, $this->config))->lintPhpTemplate($file);

        $this->assertStringContainsString('$a = [', (string) file_get_contents($file));
    }

    public function testWriteLinterMessageWithAFixer(): void
    {
        $output = new BufferedOutput();

        (new TemplateLinter($this->fixerBinary))->writeLinterMessage($output);

        $display = $output->fetch();
        $this->assertStringContainsString('Formatting generated files with:', $display);
        $this->assertStringContainsString($this->fixerBinary, $display);
        $this->assertStringContainsString('the project\'s configuration', $display);
    }

    public function testWithoutABinaryFilesStayAsGenerated(): void
    {
        $file = $this->tmp.'/Untouched.php';
        file_put_contents($file, $source = "<?php\n\$a = array( );\n");

        $linter = new TemplateLinter();

        $this->assertFalse($linter->isEnabled());
        $this->assertSame([], $linter->lintFiles([$file]));
        $this->assertSame($source, file_get_contents($file));

        $output = new BufferedOutput();
        $linter->writeLinterMessage($output);
        $this->assertStringContainsString('not formatted', $output->fetch());
    }

    public function testAPathWithSpacesIsFormatted(): void
    {
        mkdir($dir = $this->tmp.'/with space');
        file_put_contents($file = $dir.'/Spaced.php', "<?php\n\$a = array( );\n");

        try {
            $this->assertSame([], (new TemplateLinter($this->fixerBinary, $this->config))->lintFiles([$file]));
            $this->assertStringContainsString('$a = [', (string) file_get_contents($file));
        } finally {
            unlink($file);
            rmdir($dir);
        }
    }

    public function testAFailureIsReportedPerFile(): void
    {
        $missing = $this->tmp.'/Missing.php';

        $failures = (new TemplateLinter($this->fixerBinary, $this->config))->lintFiles([$missing]);

        $this->assertArrayHasKey($missing, $failures);
        $this->assertNotSame('', $failures[$missing]);
    }

    public function testBinaryFoundInSystemPath(): void
    {
        // "php" is on the PATH; the linter accepts any command found there
        $this->assertTrue((new TemplateLinter('php'))->isEnabled());
    }

    public function testMissingBinaryThrows(): void
    {
        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('The PHP-CS-Fixer binary "/does/not/exist/php-cs-fixer-nowhere" does not exist.');

        new TemplateLinter('/does/not/exist/php-cs-fixer-nowhere');
    }

    public function testCustomConfigPath(): void
    {
        $file = $this->tmp.'/WithConfig.php';
        file_put_contents($file, "<?php\n\$a = array( );\n");

        $linter = new TemplateLinter($this->fixerBinary, $this->config);
        $linter->lintPhpTemplate($file);

        $this->assertStringContainsString('$a = [', (string) file_get_contents($file));

        $output = new BufferedOutput();
        $linter->writeLinterMessage($output);
        $this->assertStringContainsString('the configuration', $output->fetch());
    }

    public function testMissingConfigThrows(): void
    {
        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('The PHP-CS-Fixer configuration "/does/not/exist/config.php" does not exist.');

        new TemplateLinter($this->fixerBinary, '/does/not/exist/config.php');
    }
}
