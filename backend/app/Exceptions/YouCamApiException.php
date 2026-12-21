<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class YouCamApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $providerStatus = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
