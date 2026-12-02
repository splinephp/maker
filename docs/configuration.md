# Configuration

`vendor/bin/maker` reads `maker.php` from the directory you run it in. The file
returns an array of settings; only the entity manager is required:

```php
<?php

return [
    'entity_manager' => static fn () => require __DIR__.'/config/entity-manager.php',
    'namespace' => 'App',
    'project_dir' => __DIR__,
    'php_cs_fixer' => __DIR__.'/vendor/bin/php-cs-fixer',
    'link_format' => 'phpstorm',
];
```

| Setting          | Required | Description                                                                                        |
| ---------------- | -------- | -------------------------------------------------------------------------------------------------- |
| `entity_manager` | Yes      | A Doctrine entity manager, or a callable returning one.                                            |
| `namespace`      | No       | The root namespace of generated classes. Defaults to `App`.                                        |
| `project_dir`    | No       | The project root. Defaults to the directory of `maker.php`.                                        |
| `php_cs_fixer`   | No       | The PHP-CS-Fixer binary. Without it, classes are written unformatted.                              |
| `link_format`    | No       | An IDE (`phpstorm`, `vscode`, `sublime`, ...) or a pattern with `%f` and `%l`, e.g. `myide://open?file=%f&line=%l`. Defaults to `file://` links. |

Spline Maker does not care how you build the entity manager: return the one your
application already configures.

To use another file:

```bash
vendor/bin/maker make:entity --config=config/maker.php
```

Inside your own console the same settings are arguments of
`MakerFactory::createEntityCommand()`. See [Framework integration](integration.md).

## Where classes are written

Classes go where your Composer autoloader maps their namespace. With

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

`App\Entity\Product` is written to `src/Entity/Product.php`, and its repository to
`src/Repository/ProductRepository.php`. There is no source directory to configure.

Entities live in `<namespace>\Entity` and repositories in `<namespace>\Repository`.
Pass a full class name, e.g. `\App\Domain\Product`, to put an entity elsewhere; its
namespace must be covered by a PSR-4 entry in `composer.json`.

## Formatting

To format generated classes with [PHP-CS-Fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer),
install it:

```bash
composer require --dev friendsofphp/php-cs-fixer
```

and point `php_cs_fixer` at its binary. PHP-CS-Fixer then uses the
`.php-cs-fixer.php` or `.php-cs-fixer.dist.php` in the directory you run the
command from, when there is one. If formatting fails, the command shows a warning
and keeps the generated file.

Run the command with `-v` to see which binary and configuration it uses.
