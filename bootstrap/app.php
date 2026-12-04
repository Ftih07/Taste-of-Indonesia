<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\LoginThrottle;
use App\Http\Middleware\TokenExpired;
use App\Http\Middleware\TrackTraffic;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(TrackTraffic::class);

        $middleware->alias([
            'check.role' => CheckRole::class,
            'token.expired' => TokenExpired::class,
            'login.throttle' => LoginThrottle::class,
        ]);

        $middleware->validateCsrfTokens(except: ['stripe/webhook']);

        // There is no route named "login"; send guests to the customer login page.
        $middleware->redirectGuestsTo(fn () => route('testimonial.login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
