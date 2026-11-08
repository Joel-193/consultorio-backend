<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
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
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No autenticado.'], 401)
            : null);

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            $authorization = $e->getPrevious();

            if (! $request->is('api/*') || ! $authorization instanceof AuthorizationException) {
                return null;
            }

            return response()->json([
                'message' => $authorization->response()?->message() ?? 'No tiene permiso para realizar esta acción.',
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $isFrameworkMessage = $e->getPrevious() instanceof ModelNotFoundException
                || $e->getMessage() === ''
                || str_starts_with($e->getMessage(), 'The route ');

            return response()->json([
                'message' => $isFrameworkMessage ? 'El recurso solicitado no existe.' : $e->getMessage(),
            ], 404);
        });
    })->create();
