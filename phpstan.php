<?php

return [
    'includes' => [
        __DIR__.'/vendor/phpstan/phpstan-phpunit/extension.neon',
    ],
    'parameters' => [
        'level' => 8,
        'paths' => [__DIR__.'/src', __DIR__.'/tests'],
        'checkUninitializedProperties' => true,
        'excludePaths' => [
            'analyseAndScan' => [
                __DIR__.'/vendor/*',
                // Code-generation templates: variables are populated via
                // extract() at render time, so they are undefined here.
                __DIR__.'/src/Resources/skeleton/*',
                // Sample "app" source used as generator input and output.
                __DIR__.'/tests/*/fixtures/*',
                __DIR__.'/tests/*/*/fixtures/*',
                // These tests build `use` statements and attribute nodes from
                // arbitrary FQCN strings to exercise string formatting.
                __DIR__.'/tests/Unit/Util/ClassSourceManipulatorTest.php',
                __DIR__.'/tests/Unit/Util/UseStatementGeneratorTest.php',
            ],
        ],
        'ignoreErrors' => [
            // Doctrine documents NamingStrategy::classToTableName() as taking a
            // class-string, but a new entity's table name is derived before its
            // class exists, which is the point of make:entity. Doctrine's naming
            // strategies only read the name string.
            ['identifier' => 'argument.type', 'path' => __DIR__.'/src/Doctrine/DoctrineHelper.php', 'message' => '#NamingStrategy::classToTableName\(\) expects class-string#', 'reportUnmatched' => false],
            // Assigned by initialize()/configure() before execute() runs.
            ['identifier' => 'property.uninitialized', 'path' => __DIR__.'/src/Command/MakerCommand.php', 'reportUnmatched' => false],
        ],
    ],
];
