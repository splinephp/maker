# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
While the project is in the `0.x` series the public API is not considered stable:
behaviour may change in any minor release.

## [Unreleased]

## [0.1.0] - Unreleased

Initial public release. Requires PHP 8.4, Doctrine ORM 3 and Symfony 8
components. Install it as a development dependency.

### Added

- **`make:entity`** through `Spline\Maker\Command\MakerCommand`, with the
  Doctrine entity and repository scaffolding, relation helpers and the class
  source manipulator ported from Symfony MakerBundle. It also asks for a new
  entity's table name (or takes `--table`) and for default values, and
  generates a non-nullable setter for a required one-way `ManyToOne`.
- **Works in any Doctrine project.** It depends on Doctrine and standalone
  Symfony components only, not on Spline or the Symfony framework.
  `vendor/bin/maker` runs on its own from a `maker.php` that returns the entity
  manager, and `MakerFactory::createEntityCommand()` adds the command to any
  `symfony/console` application.

[Unreleased]: https://github.com/splinephp/maker/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/splinephp/maker/releases/tag/v0.1.0
