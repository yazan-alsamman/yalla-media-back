<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class MetaGraphException extends RuntimeException
{
    /** @param  array<string, mixed>  $errorPayload */
    public function __construct(
        string $message,
        public readonly int $httpStatus = 502,
        public readonly array $errorPayload = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus, $previous);
    }
}
