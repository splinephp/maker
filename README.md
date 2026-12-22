<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/spline-logo-white.svg">
    <img src="docs/images/spline-logo-black.svg" alt="Spline" width="400">
  </picture>
</p>

# Spline Maker

[![CI](https://img.shields.io/github/actions/workflow/status/splinephp/maker/ci.yml?branch=main&style=flat-square&label=CI)](https://github.com/splinephp/maker/actions/workflows/ci.yml)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%208-brightgreen.svg?style=flat-square)](https://phpstan.org/)
[![License: MIT](https://img.shields.io/badge/License-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![codecov](https://img.shields.io/codecov/c/github/splinephp/maker?style=flat-square)](https://codecov.io/gh/splinephp/maker)

Framework-independent code generation for Doctrine ORM.

Spline Maker generates Doctrine entities and repositories from your terminal. It
asks for the fields and relations you need, writes the classes, and adds fields
to entities that already exist.

It is built on standalone Symfony components and works in any Doctrine ORM
project: [Spline](https://github.com/splinephp/framework), Laravel, Slim or your
own application. No framework, service container or bundle registration required.

## Features

- Interactive entity and repository generation
- Adds fields and relations to existing entities
- Doctrine field types, lengths, nullability and default values, including enums
  and `now` for dates
- `ManyToOne`, `OneToMany`, `ManyToMany` and `OneToOne` relations, with or without
  the inverse side
- Custom table names, with reserved words quoted for you
- Getters, setters, adders and removers regenerated from existing mappings
- Class paths resolved through Composer's autoloader
- Optional formatting with PHP-CS-Fixer
- A standalone CLI, or a command in your existing console

## Requirements

- PHP 8.4
- Doctrine ORM 3 and Doctrine DBAL 4.4 or later
- Symfony Console, Filesystem, Process and Uid 8

## Quick start

Install it as a dev dependency:

```bash
composer require --dev spline/maker
composer require symfony/uid
```

Create a `maker.php` in your project root that returns your Doctrine entity
manager:

```php
<?php

return [
    'entity_manager' => static fn () => require __DIR__.'/config/entity-manager.php',
];
```

Generate an entity:

```bash
vendor/bin/maker make:entity Product
```

The generator asks for the table name and the fields, and writes
`src/Entity/Product.php` and `src/Repository/ProductRepository.php` with the
usual `"App\\": "src/"` mapping. Run it again to add fields.

See [what it generates](docs/make-entity.md#what-it-generates).

## Documentation

Full guides under [docs/](docs/index.md):

- [make:entity](docs/make-entity.md) — fields, default values, enums, relations, `--regenerate`
- [Configuration](docs/configuration.md) — `maker.php`, where classes are written, formatting
- [Framework integration](docs/integration.md) — Symfony Console, Spline and Laravel

## Development

```bash
composer test   # PHPUnit
composer stan   # PHPStan, level 8
composer cs     # check the code style
composer fix    # fix the code style
```

## Credits

Spline Maker is partly derived from [Symfony MakerBundle](https://github.com/symfony/maker-bundle),
created by Fabien Potencier and the Symfony contributors under the MIT license.
Each ported file names its original authors.

## License

MIT. See [LICENSE](LICENSE).
