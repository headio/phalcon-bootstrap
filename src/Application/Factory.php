<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Headio\Phalcon\Bootstrap\Application;

use Headio\Phalcon\Bootstrap\Exception\MissingDependencyException;
use Headio\Phalcon\Bootstrap\Exception\OutOfBoundsException;
use Phalcon\Cli\Console;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Micro;
use Phalcon\Di\DiInterface;

use function is_callable;
use function is_iterable;

/**
 * A simple application factory, encapsulating module registration,
 * handler registration (micro), event management and middleware logic
 * assignment for full-stack mvc applications, micro services and
 * console applications.
 */
class Factory implements FactoryInterface
{
    /**
     * The Micro methods a middleware can be attached with.
     */
    private const MICRO_EVENTS = ['before', 'afterBinding', 'after', 'finish'];

    public function __construct(private readonly DiInterface $di)
    {
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function createForCli(): Console
    {
        $di = $this->di;
        $app = new Console($di);
        $config = $di->get('config');

        if ($config->has('modules')) {
            $app->registerModules($config->get('modules')?->toArray() ?? []);
        }

        $eventManager = $di->get('eventsManager');

        if ($config->has('middleware')) {
            foreach ($config->get('middleware')?->toArray() ?? [] as $middleware) {
                $eventManager->attach('console', $this->middleware($middleware));
            }
        }

        $app->setEventsManager($eventManager);
        $di->setShared('console', $app);

        return $app;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function createForMicro(): Micro
    {
        $di = $this->di;
        $app = new Micro($di);
        $config = $di->get('config');
        $handlers = $config->path('handlerPath', null);

        if (!is_string($handlers) || !is_file($handlers)) {
            throw new OutOfBoundsException(sprintf(
                'Could not load application handlers: handlerPath %s is not a file',
                is_string($handlers) ? '"' . $handlers . '"' : 'is not set'
            ));
        }

        // The handlers file is the application's, named by its config: it
        // mounts its routes on $app, or returns a callable that does, which
        // is called with $app (see the README).
        /** @psalm-suppress UnresolvableInclude */
        $mount = require $handlers;

        if (is_callable($mount)) {
            $mount($app);
        }

        $eventManager = $di->get('eventsManager');
        $eventManager->enablePriorities(true);

        if ($config->has('middleware')) {
            foreach ($config->get('middleware')?->toArray() ?? [] as $middleware => $event) {
                $priority = $eventManager::DEFAULT_PRIORITY;

                if (is_array($event)) {
                    [$event, $priority] = $event;
                }

                // PHP method names ignore case, so 'Before' attaches like 'before'
                $method = is_string($event) ? $this->microEvent($event) : null;

                if ($method === null) {
                    throw new OutOfBoundsException(sprintf(
                        'Unknown event "%s" for middleware %s: expected one of %s',
                        is_scalar($event) ? (string) $event : get_debug_type($event),
                        $middleware,
                        implode(', ', self::MICRO_EVENTS)
                    ));
                }

                $instance = $this->middleware($middleware);

                $eventManager->attach('micro', $instance, $priority);
                $app->{$method}($instance);
            }
        }

        $app->setEventsManager($eventManager);

        return $app;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function createForMvc(): Application
    {
        $di = $this->di;
        $app = new Application($di);
        $config = $di->get('config');
        $app->useImplicitView($config->has('view'));

        if ($config->has('modules')) {
            $app->registerModules($config->get('modules')?->toArray() ?? []);
        }

        $eventManager = $di->get('eventsManager');

        if ($config->has('middleware')) {
            foreach ($config->get('middleware')?->toArray() ?? [] as $middleware) {
                $eventManager->attach('application', $this->middleware($middleware));
            }
        }

        $app->setEventsManager($eventManager);

        return $app;
    }

    /**
     * The Micro method a middleware event names, whatever its case, or null.
     */
    private function microEvent(string $event): ?string
    {
        foreach (self::MICRO_EVENTS as $method) {
            if (strcasecmp($method, $event) === 0) {
                return $method;
            }
        }

        return null;
    }

    /**
     * Create a middleware instance from its class name.
     *
     * @throws MissingDependencyException
     */
    private function middleware(string $class): object
    {
        if (!class_exists($class)) {
            throw new MissingDependencyException(sprintf('Middleware class %s not found', $class));
        }

        return new $class();
    }
}
