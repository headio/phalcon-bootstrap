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
use Phalcon\Config\Config;
use Phalcon\Di\DiInterface;
use Mockery;
use Module\UnitTest;

class ConsoleFactoryTest extends UnitTest
{
    private $mock;

    protected function _before()
    {
        $config = new Config($this->_config());

        /** @var DiInterface */
        $di = (new DiFactory($config))->createDefaultCli();

        $this->mock = Mockery::mock(
            Factory::class,
            FactoryInterface::class,
            [$di]
        )
        ->makePartial();
    }

    protected function _after(): void
    {
        \Phalcon\Di\Di::reset();
    }

    public function testFactoryCanCreateApplication()
    {
        /** @var \Phalcon\Cli\Console */
        $result = $this->mock->createForCli();

        expect($result)->toBeInstanceOf('Phalcon\\Cli\\Console');

        expect($result->getDI())->toBeInstanceOf(DiInterface::class);
    }

    public function testFactoryCanRegisterModules(): void
    {
        /** @var \Phalcon\Cli\Console */
        $console = $this->mock->createForCli();
        $config = new Config($this->_config());
        /** @var array */
        $result = $console->getModules();

        expect($result)->toEqual($config->modules->toArray());
    }

    public function testFactoryCanRegisterEventListeners(): void
    {
        /** @var \Phalcon\Cli\Console */
        $console = $this->mock->createForCli();
        /** @var array */
        $result = $console->getEventsManager()->getListeners('console');

        expect(count($result))
            ->toEqual($console->getDI()->getConfig()['middleware']->count());
    }

    public function testFactoryCanAttachMiddleware(): void
    {
        /** @var \Phalcon\Cli\Console */
        $console = $this->mock->createForCli();
        /** @var array */
        $result = $console->getEventsManager()->getListeners('console');

        expect($result[0])->toBeInstanceOf('Stub\\Middleware\\Foo');
    }

    public function testFactoryCanSetDiHasConsoleDependency(): void
    {
        /** @var \Phalcon\Cli\Console */
        $console = $this->mock->createForCli();
        /** @var array */
        $result = $console->getDI()->get('console');

        expect($result)->toBeInstanceOf('Phalcon\\Cli\\Console');
    }

    public function testFactoryRejectsAnUnknownMiddleware(): void
    {
        $config = new Config($this->_config());
        $config->set('middleware', ['Stub\\Middleware\\DoesNotExist']);
        $di = (new DiFactory($config))->createDefaultCli();

        $this->expectException(MissingDependencyException::class);
        $this->expectExceptionMessage('Stub\\Middleware\\DoesNotExist');

        (new Factory($di))->createForCli();
    }

    /**
     * Return test config
     */
    protected function _config(): array
    {
        return [
            'dispatcher' => [
                'defaultTaskNamespace' => 'Stub\\Module\\A\\Task',
            ],
            'loader' => [
                'registerNamespaces' => [
                    'Stub\\Module\\A\\Task' => TEST_STUB_DIR . 'Module/A/Task',
                    'Stub\\Module\\B\\Task' => TEST_STUB_DIR . 'Module/B/Task',
                ],
            ],
            'locale' => 'en_GB',
            'middleware' => [
                'Stub\\Middleware\\Foo',
            ],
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
            'services' => [
                'Stub\Provider\EventManager', // load first
                'Stub\Provider\Logger',
                'Stub\Provider\Dispatcher',
                'Stub\Provider\Router',
                'Stub\Provider\ConsoleOutput',
            ],
            'timezone' => 'Europe/London',
        ];
    }
}
