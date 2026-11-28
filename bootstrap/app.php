<?php

use App\Http\Middleware\AuditUserActions;
use App\Http\Middleware\RequireModuleAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'module' => RequireModuleAccess::class,
        ]);
        $middleware->web(append: [AuditUserActions::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $exception, Request $request) {
            $message = 'Tu sesión venció. Vuelve a iniciar sesión.';
            $routeName = $request->route()?->getName();
            $returnTo = match ($routeName) {
                'products.store' => route('products.create'),
                default => null,
            };

            $requestedReturnTo = $request->header('X-Session-Return-To');
            if (is_string($requestedReturnTo)
                && str_starts_with($requestedReturnTo, '/')
                && ! str_starts_with($requestedReturnTo, '//')) {
                $returnTo = url($requestedReturnTo);
            }

            if ($returnTo) {
                $request->session()->put('url.intended', $returnTo);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('login', ['expired' => 1]),
                ], 419);
            }

            return redirect()
                ->route('login', ['expired' => 1])
                ->with('status', $message);
        });
    })->create();
