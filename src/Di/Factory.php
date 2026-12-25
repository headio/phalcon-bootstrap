<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Headio\Phalcon\Bootstrap\Di;

use Phalcon\Config\ConfigInterface;
use Headio\Phalcon\Bootstrap\Exception\MissingDependencyException;
use Headio\Phalcon\Bootstrap\Exception\RuntimeException;
use Phalcon\Di\DiInterface;
use Phalcon\Di\ServiceProviderInterface;
use Phalcon\Di\FactoryDefault;
use Phalcon\Di\FactoryDefault\Cli;

/**
 * A simple factory providing dependency injection container instantiation,
 * encapsulating the registration of service dependency definitions for
 * mvc, micro and cli applications.
 */
class Factory implements FactoryInterface
{
    public function __construct(private readonly ConfigInterface $config)
    {
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function createDefault(): DiInterface
    {
        return $this->createDefaultMvc();
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function createDefaultMvc(): DiInterface
    {
        $di = new FactoryDefault();

        return $this->create($di);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function createDefaultCli(): DiInterface
    {
        $di = new Cli();

        return $this->create($di);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function create(DiInterface $di): DiInterface
    {
        $config = $this->config;
        $config->set('cli', $di instanceof Cli);
        $di->setShared('config', $config);

        // Register the service provider definitions
        if ($config->has('services')) {
            foreach ($config->get('services')->toArray() as $service) {
                if (!class_exists($service)) {
                    throw new MissingDependencyException(sprintf('Service provider class %s not found', $service));
                }

                $provider = new $service();

                if (!$provider instanceof ServiceProviderInterface) {
                    throw new RuntimeException(sprintf(
                        'Service %s must implement %s',
                        $service,
                        ServiceProviderInterface::class
                    ));
                }

                $di->register($provider);
            }
        }

        return $di;
    }
}
