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
use Headio\Phalcon\Bootstrap\Exception\MissingDependencyException;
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

    public function testFactoryRejectsAnUnknownMicroMiddlewareEvent(): void
    {
        $config = new Config($this->_config());
        $config->merge(new Config([
            'handlerPath' => TEST_STUB_DIR . 'Config/Handlers.php',
            'middleware' => [NotFoundMiddleware::class => 'befor'],
        ]));
        $di = (new DiFactory($config))->createDefaultMvc();

        $this->expectException(OutOfBoundsException::class);
        $this->expectExceptionMessage('"befor"');

        (new Factory($di))->createForMicro();
    }

    public function testFactoryAcceptsEveryMicroMiddlewareEventInAnyCase(): void
    {
        foreach (['before', 'afterBinding', 'after', 'finish', 'Before', 'AFTERBINDING'] as $event) {
            $config = new Config($this->_config());
            $config->merge(new Config([
                'handlerPath' => TEST_STUB_DIR . 'Config/Handlers.php',
                'middleware' => [NotFoundMiddleware::class => $event],
            ]));
            $di = (new DiFactory($config))->createDefaultMvc();

            $app = (new Factory($di))->createForMicro();

            expect($app->getEventsManager()->getListeners('micro')[0])
                ->toBeInstanceOf(NotFoundMiddleware::class);
            \Phalcon\Di\Di::reset();
        }
    }

    public function testFactoryMountsMicroHandlersEitherWay(): void
    {
        // Mounted on the $app in scope, or by the callable the file returns
        foreach (['Handlers.php', 'CallableHandlers.php'] as $file) {
            $config = new Config($this->_config());
            $config->merge(new Config(['handlerPath' => TEST_STUB_DIR . 'Config/' . $file]));
            $di = (new DiFactory($config))->createDefaultMvc();

            $app = (new Factory($di))->createForMicro();
            $names = array_map(
                static fn ($route): ?string => $route->getName(),
                $app->getRouter()->getRoutes(),
            );

            expect($names)->toEqual(['apiUsers', 'apiUserRead', 'apiIndex']);
            \Phalcon\Di\Di::reset();
        }
    }

    public function testFactoryRejectsAMicroHandlerPathThatIsNoFile(): void
    {
        $config = new Config($this->_config());
        $config->merge(new Config(['handlerPath' => TEST_STUB_DIR . 'Config']));
        $di = (new DiFactory($config))->createDefaultMvc();

        $this->expectException(OutOfBoundsException::class);
        $this->expectExceptionMessage(TEST_STUB_DIR . 'Config');

        (new Factory($di))->createForMicro();
    }

    public function testFactoryRejectsAnUnknownMvcMiddleware(): void
    {
        $config = new Config($this->_config());
        $config->merge(new Config(['middleware' => ['Stub\\Middleware\\DoesNotExist']]));
        $di = (new DiFactory($config))->createDefaultMvc();

        $this->expectException(MissingDependencyException::class);
        $this->expectExceptionMessage('Stub\\Middleware\\DoesNotExist');

        (new Factory($di))->createForMvc();
    }

    public function testFactoryRejectsAnUnknownMicroMiddleware(): void
    {
        $config = new Config($this->_config());
        $config->merge(new Config([
            'handlerPath' => TEST_STUB_DIR . 'Config/Handlers.php',
            'middleware' => ['Stub\\Middleware\\DoesNotExist' => 'before'],
        ]));
        $di = (new DiFactory($config))->createDefaultMvc();

        $this->expectException(MissingDependencyException::class);
        $this->expectExceptionMessage('Stub\\Middleware\\DoesNotExist');

        (new Factory($di))->createForMicro();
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
