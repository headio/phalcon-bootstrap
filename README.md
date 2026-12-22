# Phalcon application bootstrap

A flexible application bootstrap for Phalcon-based projects  

[![CI](https://github.com/headio/phalcon-bootstrap/actions/workflows/ci.yml/badge.svg)](https://github.com/headio/phalcon-bootstrap/actions/workflows/ci.yml) [![Packagist](https://img.shields.io/packagist/v/headio/phalcon-bootstrap)](https://packagist.org/packages/headio/phalcon-bootstrap)

## Description

This library provides flexible application bootstrapping, encapsulating module registration (or handler registration for micro applications), event management and middleware logic assignment for mvc, micro and cli-based applications.
A simple factory instantiates the dependency injection container, encapsulating the registration of service dependency definitions defined in the configuration setttings.

## Dependencies

* PHP 8.2 or later
* Phalcon 5.23 or later

See composer.json for more details  

## Installation

### Composer

Open a terminal window and run:

```bash
composer require headio/phalcon-bootstrap:^5.0
```

### Versions

Releases follow [semantic versioning](https://semver.org) and are listed in the [changelog](CHANGELOG.md).

| Version | PHP | Phalcon |
|---|---|---|
| 5.x | 8.2 or later | 5.23 or later |
| 3.x | see its tag | see its tag |

The development branches `5.x`, `5.0`, `4.x`, `4.1`, `3.x` and `3.4` no longer exist, so Composer constraints such as `5.x-dev` or `4.x-dev` no longer resolve. Use `^5.0` instead, or `dev-main` for the latest unreleased code.

## Usage

### Micro applications (Api, prototype or micro service)

First create a config definition file inside your Phalcon project. This file should include the configuration settings, service & middleware definitions and a path to your handlers.

To get started, let's assume the following project structure:

```bash
├── public
│   ├── index.php
├── src
│   ├── Config
│   │    │── Config.php
│   │    │── Handlers.php
│   │── Controller
│   │── Domain
│   │── Middleware
│   │── Service
│   │── Var
│   │    │── Log
├── tests
├── vendor
├── Boot.php
├── codeception.yml
├── composer.json
├── .gitignore
├── README.md
└── .github/
```

and your PSR-4 autoload declaration is:

```json
{
    "autoload": {
        "psr-4": {
            "Foo\\": "src/"
        }
    }
}
```

Create a config file **Config.php** inside the **Config** directory and copy-&-paste the following definition:

```php
<?php

namespace Foo\Config;

use Foo\Middleware\NotFoundMiddleware;

return [
    'applicationPath' => dirname(__DIR__) . DIRECTORY_SEPARATOR,
    'debug' => true,
    'locale' => 'en_GB',
    'logPath' => dirname(__DIR__) .
        DIRECTORY_SEPARATOR . 'Var' .
        DIRECTORY_SEPARATOR . 'Log' .
        DIRECTORY_SEPARATOR,
    'handlerPath' => __DIR__ . DIRECTORY_SEPARATOR . 'Handlers.php',
    'middleware' => [
        NotFoundMiddleware::class => 'before'
    ],
    'services' => [
        'Foo\Service\EventManager',
        'Foo\Service\Logger',
    ],
    'timezone' => 'Europe/London'
];
```

The **handlerPath** declaration must include your handlers; the best strategy is to utilize Phalcon collections. The contents of this file might look something like this:

```php
<?php
namespace Foo\Config;

use Foo\Controller\Index;
use Phalcon\Mvc\Micro\Collection;

$handler = new Collection();
$handler->setHandler(Index::class, true);
$handler->setPrefix('/');
$handler->get('/', 'indexAction', 'apiIndex');
$app->mount($handler);
```

The **middleware** declaration maps each middleware class to the `Phalcon\Mvc\Micro` method it's attached with: `before`, `afterBinding`, `after` or `finish` (matched case-insensitively). To set its priority in the events manager too, give the method and the priority as a pair:

```php
'middleware' => [
    NotFoundMiddleware::class => 'before',
    CacheMiddleware::class => ['after', 10],
],
```

A middleware class that doesn't exist throws `Headio\Phalcon\Bootstrap\Exception\MissingDependencyException`, and any other method name throws `OutOfBoundsException`, as does a **handlerPath** that isn't a file.

Now, create an index file inside the **public** directory and copy-&-paste the following:

```php
<?php
declare(strict_types=1);

chdir(dirname(__DIR__));
require 'Boot.php';
```

Finally, paste the following bootstrap code inside the **Boot.php** file:

```php
<?php
declare(strict_types=1);

use Headio\Phalcon\Bootstrap\Bootstrap;
use Headio\Phalcon\Bootstrap\Di\Factory as DiFactory;
use Phalcon\Config\Config;

require_once __DIR__ . '/vendor/autoload.php';

// Micro example
(function () {
    $config = new Config(
        require __DIR__ . '/src/Config/Config.php'
    );

    $di = (new DiFactory($config))->createDefaultMvc();

    // Environment
    if (extension_loaded('mbstring')) {
        mb_internal_encoding('UTF-8');
        mb_substitute_character('none');
    }

    set_error_handler(
        function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                // Unmasked error context
                return;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        }
    );

    set_exception_handler(
        function (Throwable $e) use ($di) {
            $di->get('logger')->error($e->getMessage(), ['exception' => $e]);

            // Verbose exception handling for development
            if ($di->get('config')->debug) {
            }

            exit(1);
        }
    );

    // Run the application
    return Bootstrap::handle($di)->run($_SERVER['REQUEST_URI'], Bootstrap::Micro);
})();
```

### Mvc applications

Create a config definition file inside your Phalcon project. This file should include your configuration settings and service & middleware definitions.

Let's assume the following mvc project structure:

```bash
├── public
│   ├── index.php
├── src
│   ├── Config
│   │    │── Config.php
│   │── Controller
│   │── Domain
│   │── Middleware
│   │── Module
│   │    │── Admin
│   │    │    │── Controller
│   │    │    │── Form
│   │    │    │── Task
│   │    │    │── View
│   │    │    │── Module.php
│   │── Service
│   │── Var
│   │    │── Log
├── tests
├── vendor
├── Boot.php
├── codeception.yml
├── composer.json
├── .gitignore
├── README.md
└── .github/
```

and your PSR-4 autoload declaration is:

```json
{
    "autoload": {
        "psr-4": {
            "Foo\\": "src/"
        }
    }
}
```

Create a config file **Config.php** inside the **Config** directory and copy-&-paste the following definition:

```php
<?php

namespace Foo\Config;

return [
    'annotations' => [
        'adapter' => 'Apcu',
        'options' => [
            'lifetime' => 3600 * 24 * 30,
            'prefix' => 'annotations',
        ],
    ],
    'applicationPath' => dirname(__DIR__) . DIRECTORY_SEPARATOR,
    'baseUri' => '/',
    'debug' => true,
    'dispatcher' => [
        'defaultAction' => 'index',
        'defaultController' => 'Admin',
        'defaultControllerNamespace' => 'Foo\\Module\\Admin\\Controller',
        'defaultModule' => 'admin'
    ],
    'locale' => 'en_GB',
    'logPath' => dirname(__DIR__) .
        DIRECTORY_SEPARATOR . 'Var' .
        DIRECTORY_SEPARATOR . 'Log' .
        DIRECTORY_SEPARATOR,
    'modules' => [
        'admin' => [
            'className' => 'Foo\\Module\\Admin\\Module',
            'path' => dirname(__DIR__) . '/Module/Admin/Module.php'
        ],
    ],
    'middleware' => [
        'Foo\\Middleware\\Bar'
    ],
    'routes' => [
        'admin' => [
            'Foo\Module\Admin\Controller\Admin' => '/admin',
        ],
    ],
    'services' => [
        'Foo\Service\EventManager',
        'Foo\Service\Logger',
        'Foo\Service\Annotation',
        'Foo\Service\Router',
        'Foo\Service\View'
    ],
    'timezone' => 'Europe/London',
    'useI18n' => true,
    'view' => [
        'defaultPath' => dirname(__DIR__) . '/Module/Admin/View/',
        'compiledPath' => dirname(__DIR__) . '/Cache/Volt/',
        'compiledSeparator' => '_',
    ]
];
```

Now, create an index file inside the **public** directory and paste the following:

```php
<?php
declare(strict_types=1);

chdir(dirname(__DIR__));
require 'Boot.php';
```

Finally, paste the following bootstrap code inside the **Boot.php** file:

```php
<?php
declare(strict_types=1);

use Headio\Phalcon\Bootstrap\Bootstrap;
use Headio\Phalcon\Bootstrap\Di\Factory as DiFactory;
use Phalcon\Config\Config;

require_once __DIR__ . '/vendor/autoload.php';

// Mvc example
(function () {
    $config = new Config(
        require __DIR__ . '/src/Config/Config.php'
    );

    $di = (new DiFactory($config))->createDefaultMvc();

    // Environment
    if (extension_loaded('mbstring')) {
        mb_internal_encoding('UTF-8');
        mb_substitute_character('none');
    }

    set_error_handler(
        function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                // Unmasked error context
                return;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        }
    );

    set_exception_handler(
        function (Throwable $e) use ($di) {
            $di->get('logger')->error($e->getMessage(), ['exception' => $e]);

            // Verbose exception handling for development
            if ($di->get('config')->debug) {
            }

            exit(1);
        }
    );

    // Run the application
    return Bootstrap::handle($di)->run($_SERVER['REQUEST_URI']);
})();
```

### Console application

Create a config definition file inside your Phalcon project. This file should include your configuration settings and service & middleware definitions.

Let's assume the following project structure:

```bash
├── src
│   ├── Config
│   │    │── Config.php
│   │── Domain
│   │── Middleware
│   │── Service
│   │── Task
│   │── Var
│   │    │── Log
├── tests
├── vendor
├── Cli.php
├── codeception.yml
├── composer.json
├── .gitignore
├── README.md
└── .github/
```

and your PSR-4 autoload declaration is:

```json
{
    "autoload": {
        "psr-4": {
            "Foo\\": "src/"
        }
    }
}
```

Create a config file **Config.php** inside the **Config** directory and copy-&-paste the following definition:

```php
<?php

namespace Foo\Config;

return [
    'applicationPath' => dirname(__DIR__) . DIRECTORY_SEPARATOR,
    'locale' => 'en_GB',
    'logPath' => dirname(__DIR__) .
        DIRECTORY_SEPARATOR . 'Var' .
        DIRECTORY_SEPARATOR . 'Log' .
        DIRECTORY_SEPARATOR,
    'debug' => true,
    'dispatcher' => [
        'defaultTaskNamespace' => 'Foo\\Task',
    ],
    'middleware' => [
    ],
    'services' => [
        'Foo\Service\EventManager',
        'Foo\Service\Logger',
        'Foo\Service\ConsoleOutput',
    ],
    'timezone' => 'Europe/London'
];
```

Finally, paste the following bootstrap code inside the **Cli.php** file:

```php
<?php
declare(strict_types=1);

use Headio\Phalcon\Bootstrap\Cli\Bootstrap;
use Headio\Phalcon\Bootstrap\Di\Factory as DiFactory;
use Phalcon\Config\Config;

require_once __DIR__ . '/vendor/autoload.php';

// Cli example
(function () {
    $config = new Config(
        require __DIR__ . '/src/Config/Config.php'
    );

    $di = (new DiFactory($config))->createDefaultCli();

    // Environment
    set_error_handler(
        function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                // Unmasked error context
                return;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        }
    );

    set_exception_handler(
        function (Throwable $e) use ($di) {
            $di->get('logger')->error($e->getMessage(), ['exception' => $e]);
            $output = $di->get('consoleOutput');
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            // Verbose exception handling for development
            if ($di->get('config')->debug) {
                $output->writeln(sprintf(
                    '<error>Exception thrown in: %s at line %d.</error>',
                    $e->getFile(),
                    $e->getLine())
                );
            }

            exit(1);
        }
    );

    // Run the application
    return Bootstrap::handle($di)->run($_SERVER);
})();
```

### Console options and task actions

Phalcon's CLI dispatcher passes the options of a command (`--label=foo`) to the task action as named arguments. An action called with options must therefore accept them, either as parameters of the same name or with a variadic, or PHP fails with `Unknown named parameter`:

```php
public function createAction(mixed ...$options): int
{
    $label = $this->dispatcher->getOptions()['label'] ?? null;
    // ...
}
```

## DI container factory

From the examples above you will have noticed that we instantiated Phalcon's factory default mvc or cli container services.

```php
$config = new Config(
    require __DIR__ . '/src/Config/Config.php'
);

// Micro/Mvc
$di = (new DiFactory($config))->createDefaultMvc();

// Cli
$di = (new DiFactory($config))->createDefaultCli();
```

Naturally, you can override the factory default services by simply defining a service definition in your config file, like so:

```php
<?php
namespace Foo\Config;

return [
    'services' => [
        'Foo\Service\Router',
    ],
];
```

Each entry is the class name of a service provider implementing **Phalcon\Di\ServiceProviderInterface**. A class that doesn't exist throws `Headio\Phalcon\Bootstrap\Exception\MissingDependencyException`, and one that isn't a service provider throws `Headio\Phalcon\Bootstrap\Exception\RuntimeException`.

Then create the respective service provider and modify its behaviour:

```php
<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Foo\Service;

use Foo\Exception\OutOfRangeException;
use Phalcon\Config\Config;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Di\DiInterface;
use Phalcon\Cli\Router as CliService;
use Phalcon\Mvc\Router as MvcRouter;
use Phalcon\Mvc\Router\Annotations as MvcService;

class Router implements ServiceProviderInterface
{
    /**
     * {@inheritDoc}
     */
    public function register(DiInterface $di) : void
    {
        $di->setShared(
            'router',
            function () use ($di) {
                $config = $di->get('config');

                if ($config->get('cli')) {
                    $service = new CliService();
                    $service->setDefaultModule($config->dispatcher->defaultTaskModule);
                    return $service;
                }

                if (!$config->has('modules')) {
                    throw new OutOfRangeException('Undefined modules');
                }

                if (!$config->has('routes')) {
                    throw new OutOfRangeException('Undefined routes');
                }

                $service = new MvcService(false);
                $service->removeExtraSlashes(true);
                $service->setDefaultNamespace($config->dispatcher->defaultControllerNamespace);
                $service->setDefaultModule($config->dispatcher->defaultModule);
                $service->setDefaultController($config->dispatcher->defaultController);
                $service->setDefaultAction($config->dispatcher->defaultAction);

                foreach ($config->get('modules')->toArray() ?? [] as $module => $settings) {
                    if (!$config->routes->get($module, false)) {
                        continue;
                    }
                    foreach ($config->get('routes')->{$module}->toArray() ?? [] as $key => $val) {
                        $service->addModuleResource($module, $key, $val);
                    }
                }

                return $service;
            }
        );
    }
}
```

For complete control over the registration of service dependencies, or more generally, the services available in the container, you have two options: firstly, you can use Phalcon's base DI container, which is an empty container; or you can create your own DI container by implementing Phalcon's **Phalcon\Di\DiInterface**. See the following for an example:

```php
use Phalcon\Di\Di;
use Foo\Bar\MyDi;

$config = new Config(
    require __DIR__ . '/src/Config/Config.php'
);

// Empty DI container
$di = (new DiFactory($config))->create(new Di);

// Custom DI container
$di = (new DiFactory($config))->create(new MyDi);
```

The DI factory **create method** expects an instance of **Phalcon\Di\DiInterface**.

## Application factory

The bootstrap factory will automatically instantiate a Phalcon application and return the response. If you want to bootstrap the application yourself, you can use the application factory directly.

```php
<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

use Headio\Phalcon\Bootstrap\Application\Factory as AppFactory;
use Headio\Phalcon\Bootstrap\Di\Factory as DiFactory;
use Phalcon\Config\Config;

chdir(dirname(__DIR__));

require_once 'vendor/autoload.php';

$config = new Config(
    require 'src/Config/Config.php'
);

try {
    $di = (new DiFactory($config))->createDefaultMvc();

    /** @var Phalcon\Mvc\Application */
    $app = (new AppFactory($di))->createForMvc();

    // Do some stuff

    /** @var Phalcon\Mvc\ResponseInterface|bool */
    $response = $app->handle($_SERVER['REQUEST_URI']);

    if ($response instanceof \Phalcon\Mvc\ResponseInterface) {
        return $response->send();
    }

    return $response;
} catch(\Throwable $e) {
    echo $e->getMessage();
}
```

## Contributing

Bug reports and pull requests are welcome. Here's how changes get from a branch to a release.

### Set up and run the checks

The checks run in Docker, so you need neither PHP nor Phalcon on your machine.
The `makefile` wraps a single `php` service; `make help` lists the targets.

```bash
make build      # build the image (PHP 8.5 with Phalcon, APCu and pcov)
make check      # code style, static analysis and the test suites
make coverage   # the test suites with a coverage report
make fix        # apply the code style
make shell      # a shell in the container
```

To use another PHP version, set `PHP_VERSION`, e.g. `PHP_VERSION=8.2 make build check`.
Each version has its own image and its own Composer lock (`composer.lock.php<version>`, not committed), so switching versions needs no other step.

A change is ready when `make check` passes on PHP 8.2, the oldest version supported, and on the default. A bug fix comes with a test that fails without it.

### Branches, commits and pull requests

- **One branch, `main`.** Branch off it with a typed name: `feat/…`, `fix/…`, `docs/…`, `test/…`, `refactor/…`, `ci/…` or `chore/…`, e.g. `fix/micro-handler-path`.
- **[Conventional Commits](https://www.conventionalcommits.org).** For example `fix: name the handler path in the error`. Keep the subject under 72 characters, in the imperative, lowercase, with no trailing period. The type decides the next version (see below), so pick it carefully.
- **Changes reach `main` only by pull request.** PRs are merged with a rebase, never squashed, so every commit lands on `main` as written. Nobody pushes to `main` directly or creates tags by hand.
- **The `checks` status must pass.** It's the GitHub Actions job that runs code style and Psalm on PHP 8.2, and the tests on PHP 8.2 and 8.5. It runs on pull requests only, in a single job, to keep Actions minutes low. A PR that changes only Markdown skips the PHP steps but still reports `checks`.

### Releases

Releases are automated with [release-please](https://github.com/googleapis/release-please):

1. Each merge to `main` updates an open release PR, `chore(main): release x.y.z`. It holds the next version and its `CHANGELOG.md` entry.
2. The version comes from the commit types merged since the last release:
   - `fix:` gives a patch release;
   - `feat:` gives a minor release;
   - a `!` after the type, or a `BREAKING CHANGE:` footer, gives a major release;
   - `docs`, `test`, `ci`, `chore` and `refactor` on their own don't create a release.
3. The release PR is merged automatically once its `checks` pass. That tags the version (`vX.Y.Z`) and publishes a GitHub release. Packagist picks up the tag through its webhook.

To land several breaking changes as one major release, the maintainer sets the repository variable `RELEASE_AUTOMERGE` to `false`: the release PR then stays open, as a draft so it can't be merged by accident, and collects every merge until it's marked ready and merged by hand, or the variable is removed.

So don't edit `CHANGELOG.md` or `.release-please-manifest.json` by hand. Release-please owns them, and a release is just the next merged `feat` or `fix`.

### Working with Claude Code

The repository has a [`CLAUDE.md`](CLAUDE.md) for [Claude Code](https://claude.com/claude-code). It holds the rules above in the form Claude Code follows: how to run the checks, the code and test conventions, how CI is kept cheap, and the git and release workflow. Claude Code reads it automatically when it works in this repository.

- If you use Claude Code, it should follow `CLAUDE.md`. Review its branches, commits and pull requests against the rules above like any other contribution.
- If you change the workflow, the checks or a convention, update `CLAUDE.md` in the same pull request so the two don't drift apart.

## License

Phalcon bootstrap is open-source and licensed under [MIT License](http://opensource.org/licenses/MIT).
