<?php

namespace App\Exceptions;

use App\Traits\ApiResponses;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Throwable;

class Handler
{
    use ApiResponses;

    public function render(Throwable $e, Request $request)
    {
        if (!$request->is('api/*') && !$request->expectsJson()) {
            return null;
        }

        // Validation
        if ($e instanceof ValidationException) {
            return $this->error(
                message: 'Validation failed',
                code: 422,
                errors: $e->errors()
            );
        }

        // Authentication
        if ($e instanceof AuthenticationException) {
            return $this->error('Unauthenticated', 401);
        }

        // Authorization
        if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
            return $this->error('This action is unauthorized', 403);
        }

        // HTTP Exceptions
        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $message = match ($status) {
                404 => 'Resource not found',
                405 => 'Method not allowed',
                429 => 'Too many requests',
                default => $e->getMessage() ?: 'HTTP error occurred',
            };
            return $this->error($message, $status);
        }

        // General Errors
        $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
        $message = app()->environment('production')
            ? 'Something went wrong. Please try again later.'
            : ($e->getMessage() ?: 'Server error');

        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if (!app()->environment('production')) {
            $payload['debug'] = [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ];
        }

        return response()->json($payload, (int) $status ?: 500);
    }
}
