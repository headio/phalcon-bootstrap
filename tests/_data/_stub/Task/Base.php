<?php
/**
 * This source file is subject to the MIT License.
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this package.
 */
declare(strict_types=1);

namespace Stub\Task;

use Headio\Phalcon\Bootstrap\Exception\MissingDependencyException;
use Phalcon\Cli\Task;
use Phalcon\Mvc\ModelInterface;
use Phalcon\Mvc\Model\ResultsetInterface;
use Phalcon\Mvc\Model\ValidationFailed;
use Phalcon\Mvc\Model\Transaction\Failed as TransactionFailed;
use function implode;
use Throwable;

class Base extends Task
{
    /**
     * @var \Stub\Console\Output
     */
    protected $output;


    public function onConstruct()
    {
        if (!$this->getDI()->get('consoleOutput')) {
            throw new MissingDependencyException('Missing "ConsoleOutput" service dependency');
        }

        $this->output = $this->getDI()->get('consoleOutput');
    }

    /**
     * Render a query resultset, one record a line.
     */
    protected function displayTable(ResultsetInterface $resultset): int
    {
        if ($resultset->count() === 0) {
            $this->output->writeln('<error>No results</error>');

            return 0;
        }

        $this->output->writeln(sprintf('<info>%d record(s)</info>', $resultset->count()));

        foreach ($resultset->toArray() as $row) {
            $this->output->writeln(implode(' | ', array_map('strval', (array) $row)));
        }

        return 0;
    }

    /**
     * Render a record: its columns, then its values.
     */
    protected function displayView(array $columns, array $data): int
    {
        $this->output->writeln(implode(' | ', $columns));
        $this->output->writeln(implode(' | ', array_map('strval', $data)));

        return 0;
    }

    /**
     * Handle exception
     */
    protected function handleException(Throwable $e): string
    {
        $exceptionMessage = $e->getMessage();
        /**
         * Normalize the transaction failed and entity validation
         * error messages for the console.
         */
        if ($e instanceof TransactionFailed || $e instanceof ValidationFailed) {
            if (!empty($e->getRecordMessages())) {
                /** @var Array */
                $validationErrors = $this->getValidationErrors($e->getRecord());

                foreach ($validationErrors as $key => $message) {
                    $errors[] = $key . ': ' . $message;
                }

                if (!empty($errors)) {
                    $exceptionMessage .= PHP_EOL . implode(' ' . PHP_EOL, $errors);
                }
            }
        }

        return $exceptionMessage;
    }

    /**
     * Return an array representation of the model validation errors.
     */
    private function getValidationErrors(ModelInterface $model): array
    {
        $errors = [];

        if ($model->validationHasFailed()) {
            foreach ($model->getMessages() as $message) {
                if (isset($errors[$message->getField()])) {
                    $errors[$message->getField()] .= ' ' . $message->getmessage();
                } else {
                    $errors[$message->getField()] = $message->getmessage();
                }
            }
        }

        return $errors;
    }
}
