<?php

use App\Exceptions\RoscaException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! str_starts_with($request->path(), 'api/')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'داده‌های ورودی نامعتبر است',
                'errors'  => $e->errors(),
                'code'    => 'VALIDATION_ERROR',
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! str_starts_with($request->path(), 'api/')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'احراز هویت الزامی است',
                'errors'  => [],
                'code'    => 'UNAUTHENTICATED',
            ], 401);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! str_starts_with($request->path(), 'api/')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'شما مجاز به انجام این عملیات نیستید',
                'errors'  => [],
                'code'    => 'FORBIDDEN',
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! str_starts_with($request->path(), 'api/')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'منبع درخواستی یافت نشد',
                'errors'  => [],
                'code'    => 'NOT_FOUND',
            ], 404);
        });

        $exceptions->render(function (RoscaException $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! str_starts_with($request->path(), 'api/')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => [],
                'code'    => $e->getErrorCode(),
            ], $e->getStatusCode());
        });

        $exceptions->render(function (\Throwable $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! str_starts_with($request->path(), 'api/')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => app()->isProduction() ? 'خطای سرور' : $e->getMessage(),
                'errors'  => [],
                'code'    => 'SERVER_ERROR',
            ], 500);
        });
    })->create();
