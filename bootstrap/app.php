<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        $middleware->appendToGroup('web', [
            EnsureActiveAccount::class,
        ]);
        $middleware->alias(['2fa' => RequireTwoFactor::class, 'api-token' => AuthenticateApiToken::class]);

        $middleware->redirectGuestsTo(function (Request $request) {
            $staffOnly = [
                'clients', 'clients/*', 'users', 'users/*', 'invitations', 'invitations/*',
                'audit', 'audit/*', 'tasks', 'tasks/*', 'visits', 'visits/*',
                'assets', 'assets/*', 'auctions', 'auctions/*', 'templates', 'templates/*',
                'settings/webhooks', 'settings/webhooks/*', 'settings/billing', 'settings/billing/*',
            ];

            return $request->is(...$staffOnly) ? route('falcon.login') : route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
