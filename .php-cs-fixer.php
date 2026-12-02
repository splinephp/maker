<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__.'/src')
    ->exclude(['Resources'])
    ->in(__DIR__.'/tests')
    ->exclude(['Unit/Util/fixtures', 'Unit/fixtures'])
    ->append([__FILE__, __DIR__.'/phpstan.php', __DIR__.'/bin/maker']);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
        '@Symfony' => true,
        // Inline /** @var */ and /** @phpstan-ignore */ are read by PHPStan;
        // turning them into plain comments would drop the types it relies on.
        'phpdoc_to_comment' => [
            'ignored_tags' => ['var', 'phpstan-var', 'phpstan-ignore', 'phpstan-ignore-next-line', 'phpstan-ignore-line', 'phpstan-impure'],
            'allow_before_return_statement' => true,
        ],
    ])
    ->setFinder($finder);
