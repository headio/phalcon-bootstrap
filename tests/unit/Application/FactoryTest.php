<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Unit\Application;

use Headio\Phalcon\Bootstrap\Application\Factory;
use Headio\Phalcon\Bootstrap\Application\FactoryInterface;
use Headio\Phalcon\Bootstrap\Di\Factory as DiFactory;
use Headio\Phalcon\Bootstrap\Exception\OutOfBoundsException;
use Phalcon\Config\Config;
use Phalcon\Di\DiInterface;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Micro;
use Mockery;
use Module\UnitTest;
use Stub\Middleware\NotFoundMiddleware;

class FactoryTest extends UnitTest
{
    public function testFactoryCanCreateMvcApplication(): void
    {
        $config = new Config($this->_config());
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Application */
        $result = $mock->createForMvc();

        expect($result)->toBeInstanceOf(Application::class);

        expect($result->getDI())->toBeInstanceOf(DiInterface::class);
    }

    public function testFactoryCanNotCreateMicroApplication(): void
    {
        $this->expectException(OutOfBoundsException::class);

        $this->expectExceptionMessage('Could not load application handlers');

        $config = new Config($this->_config());
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Micro */
        $result = $mock->createForMicro();
    }

    public function testFactoryCanCreateMicroApplication(): void
    {
        $config = new Config($this->_config());
        $config->merge(
            new Config(
                [
                    'handlerPath' => TEST_STUB_DIR . 'Config' .
                        DIRECTORY_SEPARATOR .
                        'Handlers.php',
                ]
            )
        );
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Micro */
        $result = $mock->createForMicro();

        expect($result)->toBeInstanceOf(Micro::class);

        expect($result->getDI())->toBeInstanceOf(DiInterface::class);
    }

    public function testFactoryCanRegisterModulesForMvcApplication(): void
    {
        $config = new Config($this->_config());
        $config->merge(
            new Config(
                [
                    'modules' => [
                        'A' => [
                            'className' => 'Stub\\Module\\A\\Module',
                            'path' => TEST_STUB_DIR . 'Module/A/Module.php',
                        ],
                        'B' => [
                            'className' => 'Stub\\Module\\B\\Module',
                            'path' => TEST_STUB_DIR . 'Module/B/Module.php',
                        ],
                        'C' => [
                            'className' => 'Stub\\Module\\C\\Module',
                            'path' => TEST_STUB_DIR . 'Module/C/Module.php',
                        ],
                    ],
                ]
            )
        );
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();
        $app = $mock->createForMvc();

        /** @var array */
        $result = $app->getModules();

        expect($result)->toEqual($config->modules->toArray());
    }

    public function testFactoryCanRegisterEventListenersForMvcApplication(): void
    {
        $config = new Config($this->_config());
        $config->merge(
            new Config(
                [
                    'middleware' => [
                        'Stub\\Middleware\\Foo',
                    ],
                ]
            )
        );
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Application */
        $app = $mock->createForMvc();

        /** @var array */
        $result = $app->getEventsManager()->getListeners('application');

        expect(count($result))
            ->toEqual($app->getDI()->getConfig()['middleware']->count());
    }

    public function testFactoryCanRegisterEventListenersForMicroApplication(): void
    {
        $config = new Config($this->_config());
        $config->merge(
            new Config(
                [
                    'handlerPath' => TEST_STUB_DIR . 'Config' .
                        DIRECTORY_SEPARATOR .
                        'Handlers.php',
                    'middleware' => [
                        NotFoundMiddleware::class => 'before',
                    ],
                    'modules' => [],
                ]
            )
        );
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Application */
        $app = $mock->createForMicro();

        /** @var array */
        $result = $app->getEventsManager()->getListeners('micro');

        expect(count($result))
            ->toEqual($app->getDI()->getConfig()['middleware']->count());
    }

    public function testFactoryCanAttachMiddlewareToMvcApplication(): void
    {
        $config = new Config($this->_config());
        $config->merge(
            new Config(
                [
                    'middleware' => [
                        'Stub\\Middleware\\Foo',
                    ],
                ]
            )
        );
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Application */
        $app = $mock->createForMvc();

        /** @var array */
        $result = $app->getEventsManager()->getListeners('application');

        expect($result[0])->toBeInstanceOf('Stub\\Middleware\\Foo');
    }

    public function testFactoryCanAttachMiddlewareToMicroApplication(): void
    {
        $config = new Config($this->_config());
        $config->merge(
            new Config(
                [
                    'handlerPath' => TEST_STUB_DIR . 'Config' .
                        DIRECTORY_SEPARATOR .
                        'Handlers.php',
                    'middleware' => [
                        NotFoundMiddleware::class => 'before',
                    ],
                ]
            )
        );
        $di = (new DiFactory($config))->createDefaultMvc();
        $mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();

        /** @var Micro */
        $app = $mock->createForMicro();

        /** @var array */
        $result = $app->getEventsManager()->getListeners('micro');

        expect($result[0])->toBeInstanceOf('Stub\\Middleware\\NotFoundMiddleware');
    }

    /**
     * Return test config
     */
    protected function _config(): array
    {
        return [
            'middleware' => [],
            'services' => [
                'Stub\Provider\EventManager',
            ],
        ];
    }
}
