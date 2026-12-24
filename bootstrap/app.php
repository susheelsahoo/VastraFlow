<?php

use App\Http\Middleware\EnsureCustomerIsActive;
use App\Http\Middleware\EnsureUserCanUsePointOfSale;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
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
        $middleware->validateCsrfTokens(except: ['checkout/razorpay/webhook']);
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('pos/*')) {
                return route('pos.login');
            }

            if ($request->is('account', 'account/*')) {
                return route('customer.login');
            }

            return route('admin.login');
        });
        $middleware->redirectUsersTo(function (Request $request): string {
            if ($request->is('login', 'register', 'forgot-password', 'reset-password', 'reset-password/*', 'account', 'account/*')) {
                return route('customer.account');
            }

            if ($request->is('pos/*')) {
                return route('pos.preview');
            }

            return route('admin.dashboard');
        });
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsActive::class,
            'customer.active' => EnsureCustomerIsActive::class,
            'pos' => EnsureUserCanUsePointOfSale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
