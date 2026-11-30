<?php

declare(strict_types=1);

namespace App\Services\Helpers;

use Phalcon\Http\ResponseInterface;
use Phalcon\Messages\Messages;
use Throwable;

class ResponseHelper
{
    private static function error(
        ResponseInterface $response,
        int $statusCode,
        string $code,
        string $message,
        array $details = []
    ): ResponseInterface {
        return $response
            ->setStatusCode($statusCode)
            ->setJsonContent([
                'error' => [
                    'code' => $code,
                    'message' => $message,
                    'details' => $details,
                ],
            ]);
    }

    public static function badRequestError(
        ResponseInterface $response,
        string $message = 'Bad request',
        array $details = []
    ): ResponseInterface {
        return self::error($response, 400, 'BAD_REQUEST', $message, $details);
    }

    public static function unauthorizedError(
        ResponseInterface $response,
        string $message = 'Unauthorized'
    ): ResponseInterface {
        return self::error($response, 401, 'UNAUTHORIZED', $message);
    }

    public static function forbiddenError(
        ResponseInterface $response,
        string $message = 'Forbidden'
    ): ResponseInterface {
        return self::error($response, 403, 'FORBIDDEN', $message);
    }

    public static function notFoundError(
        ResponseInterface $response,
        string $message = 'Resource not found'
    ): ResponseInterface {
        return self::error($response, 404, 'NOT_FOUND', $message);
    }

    public static function conflictError(
        ResponseInterface $response,
        string $message = 'Conflict',
        array $details = []
    ): ResponseInterface {
        return self::error($response, 409, 'CONFLICT', $message, $details);
    }

    public static function validationError(
        ResponseInterface $response,
        Messages $messages
    ): ResponseInterface {
        $errors = [];
        foreach ($messages as $message) {
            $errors[$message->getField()][] = $message->getMessage();
        }

        return self::error($response, 422, 'VALIDATION_ERROR', 'Validation failed', $errors);
    }

    public static function serverError(
        ResponseInterface $response,
        Throwable $exception
    ): ResponseInterface {
        return self::error($response, 500, 'INTERNAL_ERROR', $exception->getMessage());
    }
}
