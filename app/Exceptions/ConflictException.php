<?php

declare(strict_types=1);

namespace App\Exceptions;

class ConflictException extends ApiException
{
    public function __construct(string $message = 'Conflict', array $details = [])
    {
        parent::__construct($message, 409, 'CONFLICT', $details);
    }
}
