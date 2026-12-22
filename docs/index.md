<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="images/spline-logo-white.svg">
    <img src="images/spline-logo-black.svg" alt="Spline" width="400">
  </picture>
</p>

# Spline Maker

Spline Maker generates Doctrine entities and repositories from your terminal. It
asks for the fields and relations you need, writes the classes, and adds fields to
entities that already exist.

It needs Doctrine ORM and a few standalone Symfony components (Console, Filesystem,
Process and Uid), and nothing else: no framework, service container or bundle. Use
it on its own through `vendor/bin/maker`, or add the command to the console your
application already has.

## What it does not do

Spline Maker only generates code. Your application stays responsible for its
Doctrine configuration, database connection, entity mapping paths and migrations.

## Documentation

| Guide | What it covers |
|-------|----------------|
| [make:entity](make-entity.md) | Creating and extending entities: fields, default values, enums, relations, `--regenerate` |
| [Configuration](configuration.md) | `maker.php`, where classes are written, formatting with PHP-CS-Fixer |
| [Framework integration](integration.md) | Adding the command to Symfony Console, Spline or Laravel |
