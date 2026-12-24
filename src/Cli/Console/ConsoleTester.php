<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Headio\Phalcon\Bootstrap\Cli\Console;

use Headio\Phalcon\Bootstrap\Exception\MissingDependencyException;
use Phalcon\Cli\Console;
use Phalcon\Cli\TaskInterface;
use Closure;

use function ftruncate;
use function rewind;
use function stream_get_contents;

final class ConsoleTester
{
    private ?TaskInterface $task = null;

    public function __construct(private readonly Console $console)
    {
    }

    /**
     * Set the stream handler to capture the output stream: a closure
     * returning the `consoleOutput` service for the test, any object with
     * a getStream() method that returns the stream it writes to (such as
     * symfony/console's StreamOutput, or an output class of your own).
     *
     * @throws MissingDependencyException
     */
    public function setStream(Closure $closure): static
    {
        $di = $this->console->getDI();

        if (!$di->has('consoleOutput')) {
            throw new MissingDependencyException(
                'Missing "ConsoleOutput" service dependency'
            );
        }

        $di->getService('consoleOutput')->setDefinition($closure);

        return $this;
    }

    /**
     * Execute the console command and capture the output stream.
     */
    public function execute(array $server): void
    {
        /** @var TaskInterface */
        $this->task = $this->console->setArgument($server)->handle();
    }

    /**
     * Return the console application instance.
     */
    public function getApplication(): Console
    {
        return $this->console;
    }

    /**
     * Return the current task instance.
     */
    public function getTask(): ?TaskInterface
    {
        return $this->task;
    }

    /**
     * Return the stream output from the stream handler.
     */
    public function getOutput(): string
    {
        $di = $this->console->getDI();
        $stream = $di->get('consoleOutput')->getStream();

        if (!$stream) {
            return '';
        }

        rewind($stream);
        $contents = stream_get_contents($stream);

        return $contents === false ? '' : $contents;
    }
}
