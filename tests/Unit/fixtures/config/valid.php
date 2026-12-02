<?php

// Used by ConfigTest: the entity manager is built lazily by the callable.
return [
    'entity_manager' => static fn () => \Spline\Maker\Tests\Unit\ConfigTest::entityManager(),
    'namespace' => 'Acme\\Shop',
    'link_format' => 'vscode',
];
