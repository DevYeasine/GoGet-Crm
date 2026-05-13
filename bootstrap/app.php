<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Helpers\ApiResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // CORS middleware — runs before everything
        $middleware->prepend(\Illuminate\Http\Middleware\HandleCors::class);

        // Sanctum stateful domains (for SPA cookie auth — optional if token-only)
        $middleware->statefulApi();

        // Custom route-level middleware aliases
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Global API exception handler — returns JSON for all API routes
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {

                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return ApiResponse::validationError($e->errors());
                }

                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return ApiResponse::unauthorized('Unauthenticated. Please log in.');
                }

                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    return ApiResponse::forbidden();
                }

                if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                    $model = class_basename($e->getModel());
                    return ApiResponse::notFound("{$model} not found.");
                }

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return ApiResponse::notFound('Endpoint not found.');
                }

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
                    return ApiResponse::error('Method not allowed.', [], 405);
                }

                if ($e instanceof \Illuminate\Database\QueryException) {
                    return ApiResponse::serverError('Database error occurred.');
                }

                // Generic fallback
                $code = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
                $message = app()->isProduction()
                    ? 'An unexpected error occurred.'
                    : $e->getMessage();

                return ApiResponse::error($message, [], $code);
            }
        });

    })->create();