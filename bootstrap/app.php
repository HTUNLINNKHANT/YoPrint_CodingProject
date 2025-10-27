<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle API exceptions with JSON responses
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                // Determine status code
                $statusCode = 500;
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
                    $statusCode = $e->getStatusCode();
                }
                
                // Handle validation exceptions
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'message' => 'Validation failed',
                        'errors' => $e->errors(),
                        'error' => 'VALIDATION_ERROR',
                    ], 422);
                }
                
                // Handle model not found exceptions
                if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                    return response()->json([
                        'message' => 'Resource not found',
                        'error' => 'NOT_FOUND',
                    ], 404);
                }
                
                // Handle authentication exceptions
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'message' => 'Unauthenticated',
                        'error' => 'UNAUTHENTICATED',
                    ], 401);
                }
                
                // Handle authorization exceptions
                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    return response()->json([
                        'message' => 'Unauthorized',
                        'error' => 'UNAUTHORIZED',
                    ], 403);
                }
                
                // Handle database exceptions
                if ($e instanceof \Illuminate\Database\QueryException) {
                    \Illuminate\Support\Facades\Log::error('Database error in API request', [
                        'url' => $request->fullUrl(),
                        'error' => $e->getMessage(),
                    ]);
                    
                    return response()->json([
                        'message' => 'A database error occurred. Please try again.',
                        'error' => 'DATABASE_ERROR',
                    ], 500);
                }
                
                // Handle general exceptions
                $message = config('app.debug') 
                    ? $e->getMessage() 
                    : 'An error occurred. Please try again.';
                
                return response()->json([
                    'message' => $message,
                    'error' => 'SERVER_ERROR',
                ], $statusCode >= 400 && $statusCode < 600 ? $statusCode : 500);
            }
        });
    })->create();
