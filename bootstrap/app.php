<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => \App\Http\Middleware\AdminOnly::class, 'super' => \App\Http\Middleware\SuperOnly::class, 'open' => \App\Http\Middleware\OpenCompany::class]);
        $middleware->web(append: [\App\Http\Middleware\KeepActive::class]);
        $middleware->preventRequestForgery(except: ['webhooks/cashfree']); // checked by its signature instead
        $middleware->trustProxies(at: '*'); // the site sits behind the host's own proxy
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
