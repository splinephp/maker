# Framework integration

`vendor/bin/maker` works on its own. To offer `make:entity` from the console you
already have instead, `MakerFactory` builds the command for any `symfony/console`
application.

Register it in development only: Spline Maker is a dev dependency and is not
installed in production.

## Symfony Console

```php
use Spline\Maker\MakerFactory;

$classLoader = require __DIR__.'/vendor/autoload.php';

$application->addCommand(MakerFactory::createEntityCommand(
    $entityManager,
    $classLoader,
    projectDir: __DIR__,
    rootNamespace: 'App',
    phpCsFixer: __DIR__.'/vendor/bin/php-cs-fixer', // optional
    linkFormat: 'phpstorm',                         // optional
));
```

| Argument        | Description                                                                         |
| --------------- | ----------------------------------------------------------------------------------- |
| `entityManager` | Your Doctrine entity manager.                                                       |
| `classLoader`   | Composer's class loader, which `require 'vendor/autoload.php'` returns.              |
| `projectDir`    | The project root.                                                                   |
| `rootNamespace` | The root namespace of generated classes. Defaults to `App`.                         |
| `phpCsFixer`    | The PHP-CS-Fixer binary, or `null` to leave classes unformatted.                    |
| `linkFormat`    | An IDE or link pattern for clickable paths, as in [Configuration](configuration.md). |

This works for a Spline console, your own Symfony Console application, or any other
runner built on it. When that console also has Doctrine Migrations, `make:entity`
ends by naming its diff command.

## Spline

A Spline application builds its console in its own runner. Add the command there,
guarded so a production install without the dev dependency still boots:

```php
use Spline\Maker\MakerFactory;

if (class_exists(MakerFactory::class)) {
    $application->addCommand(MakerFactory::createEntityCommand(
        $entityManager,
        $classLoader,
        projectDir: $projectDir,
    ));
}
```

## Laravel

With [Laravel Doctrine ORM](https://github.com/laravel-doctrine/orm), register the
command in a service provider's `boot()`:

```php
use Doctrine\ORM\EntityManagerInterface;
use Illuminate\Console\Application as Artisan;
use Spline\Maker\MakerFactory;

public function boot(): void
{
    if (!$this->app->environment('local') || !class_exists(MakerFactory::class)) {
        return;
    }

    Artisan::starting(function (Artisan $artisan): void {
        $artisan->addCommand(MakerFactory::createEntityCommand(
            $this->app->make(EntityManagerInterface::class),
            require base_path('vendor/autoload.php'),
            projectDir: base_path(),
        ));
    });
}
```

Then run it through Artisan:

```bash
php artisan make:entity Product
```

With Laravel's default mapping, classes are written to `app/Entity/` and
`app/Repository/`. Laravel Doctrine looks in `app/Entities` by default, so add the
new folder in `config/doctrine.php`:

```php
'paths' => [
    base_path('app/Entity'),
],
```

Laravel already requires `symfony/uid`. Tested with Laravel 13 and Laravel
Doctrine ORM 3.3.
