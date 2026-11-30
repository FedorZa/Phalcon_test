<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class ApiException extends RuntimeException
{
    public int $statusCode;
    public string $errorCode;
    public array $details;

    public function __construct(
        string $message,
        int $statusCode = 400,
        string $errorCode = 'BAD_REQUEST',
        array $details = []
    ) {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->details = $details;
    }
}
