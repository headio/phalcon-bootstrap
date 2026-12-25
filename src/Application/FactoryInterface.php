<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Headio\Phalcon\Bootstrap\Application;

use Phalcon\Cli\Console;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Micro;

interface FactoryInterface
{
    /**
     * Bootstrap a console application, encapsulating
     * module registration, event management and
     * middleware logic assignment.
     *
     * @throws \Headio\Phalcon\Bootstrap\Exception\MissingDependencyException if a middleware class doesn't exist
     */
    public function createForCli(): Console;

    /**
     * Bootstrap an api or micro service, encapsulating
     * handler registration, event management and middleware
     * logic assignment.
     *
     * The handlerPath file mounts its routes on the $app in its scope, or
     * returns a callable that mounts them, fn (Micro $app): void, which is
     * called with the application.
     *
     * @throws \Headio\Phalcon\Bootstrap\Exception\OutOfBoundsException if handlerPath is no file, or a
     *   middleware names an event other than before, afterBinding, after or finish
     * @throws \Headio\Phalcon\Bootstrap\Exception\MissingDependencyException if a middleware class doesn't exist
     */
    public function createForMicro(): Micro;

    /**
     * Bootstrap an application following the mvc pattern,
     * encapsulating module registration, event management
     * and middleware logic assignment.
     *
     * @throws \Headio\Phalcon\Bootstrap\Exception\MissingDependencyException if a middleware class doesn't exist
     */
    public function createForMvc(): Application;
}
