<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'check_status' => \App\Http\Middleware\CheckUserStatus::class,
            'track_employee' => \App\Http\Middleware\TrackEmployeeActivity::class,
            'accounting_staff' => \App\Http\Middleware\AccountingStaffMiddleware::class,
        ]);

        $middleware->prependToGroup('api', [
            \App\Http\Middleware\AssignCorrelationId::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\TrackEmployeeActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\App\Exceptions\InsufficientBalanceException $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Resource not found',
            ], 404);
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated',
            ], 401);
        });

        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e) {
            return response()->json([
                'status' => false,
                'message' => 'You do not have the required permissions.',
            ], 403);
        });

        $exceptions->render(function (\App\Exceptions\MetaGraphException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'meta_error' => $e->errorPayload,
            ], min(599, max(400, $e->httpStatus)));
        });
    })
    ->create();