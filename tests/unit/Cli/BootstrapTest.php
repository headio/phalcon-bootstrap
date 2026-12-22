<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Unit\Cli;

use Headio\Phalcon\Bootstrap\Application\FactoryInterface;
use Headio\Phalcon\Bootstrap\Cli\Bootstrap;
use Mockery;
use Module\UnitTest;
use Phalcon\Cli\Console;
use Phalcon\Cli\Task;
use Phalcon\Di\Di;
use Phalcon\Di\FactoryDefault\Cli;

/**
 * The real console Bootstrap, with a mocked application factory.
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
        $result = Bootstrap::handle(new Cli());

        expect($result)->toBeInstanceOf(Bootstrap::class);
    }

    public function testRunHandlesTheCommandLineArguments(): void
    {
        $argv = ['cli.php', 'main', 'index'];
        $task = new Task();

        $console = Mockery::mock(Console::class);
        $console->expects()->setArgument($argv)->andReturnSelf();
        $console->expects()->handle()->andReturn($task);

        $factory = Mockery::mock(FactoryInterface::class);
        $factory->expects()->createForCli()->andReturn($console);

        $result = (new Bootstrap($factory))->run(['argv' => $argv]);

        expect($result)->toBe($task);
    }
}
