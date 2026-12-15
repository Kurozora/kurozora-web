<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ContributionConflictException extends ConflictHttpException
{
    /**
     * The current value of each field that changed since it was read.
     *
     * @var array
     */
    public readonly array $currentValues;

    /**
     * Create a new exception instance.
     *
     * @param array  $currentValues
     * @param string $message
     */
    public function __construct(array $currentValues, string $message)
    {
        parent::__construct($message);

        $this->currentValues = $currentValues;
    }
}
