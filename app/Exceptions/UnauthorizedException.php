<?php

declare(strict_types=1);

namespace App\Exceptions;

class UnauthorizedException extends ApiException
{
    public function __construct(string $message = 'Invalid or missing bearer token')
    {
        parent::__construct($message, 401, 'UNAUTHORIZED');
    }
}
