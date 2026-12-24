<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Stub\Console;

use function fwrite;
use function preg_replace;

/**
 * A console output for the tests: lines written to a stream, their
 * `<info>`-style tags left out. The ConsoleTester reads the stream back
 * (getStream()), so it stands in for any output a console app uses.
 */
final class Output
{
    /**
     * @var resource
     */
    private $stream;

    /**
     * @param resource|null $stream STDOUT by default
     */
    public function __construct($stream = null)
    {
        $this->stream = $stream ?? STDOUT;
    }

    public function writeln(string $message): void
    {
        fwrite($this->stream, (string) preg_replace('#</?[a-z]*>#', '', $message) . PHP_EOL);
    }

    /**
     * @return resource
     */
    public function getStream()
    {
        return $this->stream;
    }
}
