<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Headio\Phalcon\Bootstrap\Di;

use Phalcon\Di\DiInterface;

interface FactoryInterface
{
    /**
     * Return an instance of a dependency injection container,
     * automatically registering service dependency definitions.
     *
     * @throws \Headio\Phalcon\Bootstrap\Exception\MissingDependencyException if a service provider class doesn't exist
     * @throws \Headio\Phalcon\Bootstrap\Exception\RuntimeException if a service isn't a ServiceProviderInterface
     */
    public function create(DiInterface $di): DiInterface;

    /**
     * Create an instance of Phalcon's factory default dependency
     * injection container for a web application, Micro or Mvc: the same
     * container as createDefaultMvc(), by a name that fits both.
     */
    public function createDefault(): DiInterface;

    /**
     * Create an instance of Phalcon's factory default dependency
     * injection container for the mvc environment (or a Micro
     * application: see createDefault()).
     */
    public function createDefaultMvc(): DiInterface;

    /**
     * Create an instance of Phalcon's factory default dependency
     * injection container for the cli environment.
     */
    public function createDefaultCli(): DiInterface;
}
