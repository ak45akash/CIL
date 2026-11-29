<?php

namespace App\Support\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * One error shape for every API failure:
 *   { "error": { "code": "not_found", "message": "…", "fields": { … } } }
 * Messages are fixed per code so nothing internal (paths, SQL, class names) leaks.
 */
final class ApiErrors
{
    private const MESSAGES = [
        400 => ['bad_request', 'The request could not be understood.'],
        401 => ['unauthenticated', 'Authentication is required.'],
        403 => ['forbidden', 'You are not allowed to do this.'],
        404 => ['not_found', 'No matching public record found.'],
        405 => ['method_not_allowed', 'This method is not supported for this endpoint.'],
        422 => ['validation_failed', 'Some of the values sent are not valid.'],
        429 => ['too_many_requests', 'Too many requests. Please wait and try again.'],
        500 => ['server_error', 'Something went wrong on our side.'],
        503 => ['unavailable', 'The service is temporarily unavailable.'],
    ];

    public static function render(Throwable $e): JsonResponse
    {
        [$status, $headers] = match (true) {
            $e instanceof ValidationException => [422, []],
            $e instanceof ModelNotFoundException => [404, []],
            $e instanceof AuthenticationException => [401, []],
            $e instanceof AuthorizationException => [403, []],
            $e instanceof ThrottleRequestsException, $e instanceof HttpExceptionInterface => [$e->getStatusCode(), $e->getHeaders()],
            default => [500, []],
        };

        return self::response($status, $e instanceof ValidationException ? $e->errors() : null, $headers);
    }

    public static function response(int $status, ?array $fields = null, array $headers = []): JsonResponse
    {
        [$code, $message] = self::MESSAGES[$status] ?? ($status >= 500 ? self::MESSAGES[500] : self::MESSAGES[400]);

        return response()->json(['error' => array_filter([
            'code' => $code,
            'message' => $message,
            'fields' => $fields,
        ], fn ($v) => $v !== null)], $status, $headers);
    }
}
