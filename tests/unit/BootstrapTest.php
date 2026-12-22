<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Unit;

use Headio\Phalcon\Bootstrap\Application\FactoryInterface;
use Headio\Phalcon\Bootstrap\Bootstrap;
use Headio\Phalcon\Bootstrap\BootstrapInterface;
use Mockery;
use Module\UnitTest;
use Phalcon\Di\Di;
use Phalcon\Di\FactoryDefault;
use Phalcon\Http\ResponseInterface;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Micro;

/**
 * The real Bootstrap, with a mocked application factory: what's under test is
 * how run() drives the application the factory makes.
 */
class BootstrapTest extends UnitTest
{
    protected function _after(): void
    {
        Mockery::close();
        Di::reset();
    }

    public function testHandleReturnsABootstrap(): void
    {
        $result = Bootstrap::handle(new FactoryDefault());

        expect($result)->toBeInstanceOf(Bootstrap::class);
    }

    public function testRunHandlesTheUriWithAMicroApplication(): void
    {
        $app = new Micro(new FactoryDefault());
        $app->get('/hello', fn () => 'Hello world');

        $factory = Mockery::mock(FactoryInterface::class);
        $factory->expects()->createForMicro()->andReturn($app);
        $factory->expects()->createForMvc()->never();

        $result = (new Bootstrap($factory))->run('/hello', BootstrapInterface::Micro);

        expect($result)->toEqual('Hello world');
    }

    public function testRunSendsTheResponseOfAnMvcApplication(): void
    {
        $response = Mockery::mock(ResponseInterface::class);
        $response->expects()->send()->once()->andReturnSelf();

        $app = Mockery::mock(Application::class);
        $app->expects()->handle('/admin')->andReturn($response);

        $factory = Mockery::mock(FactoryInterface::class);
        $factory->expects()->createForMvc()->andReturn($app);
        $factory->expects()->createForMicro()->never();

        $result = (new Bootstrap($factory))->run('/admin');

        expect($result)->toBe($response);
    }

    public function testRunReturnsWhatAnMvcApplicationReturnsWhenItIsNoResponse(): void
    {
        $app = Mockery::mock(Application::class);
        $app->expects()->handle('/admin')->andReturn(false);

        $factory = Mockery::mock(FactoryInterface::class);
        $factory->expects()->createForMvc()->andReturn($app);

        $result = (new Bootstrap($factory))->run('/admin');

        expect($result)->toBeFalse();
    }
}
