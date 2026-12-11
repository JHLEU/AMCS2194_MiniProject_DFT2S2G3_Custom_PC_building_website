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
        // The local Cloudflare Tunnel forwards both client IP and original scheme.
        $middleware->trustProxies(
            at: ['127.0.0.1', '::1'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->prependToPriorityList(
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            \App\Http\Middleware\VerifyErpAccessKey::class,
        );

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'erp.key' => \App\Http\Middleware\VerifyErpAccessKey::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            // Never reveal that the ERP exists (or where its login lives) to guests.
            if ($request->is('erp', 'erp/*')) {
                abort(404);
            }

            if ($request->is('cart', 'cart/*', 'checkout', 'checkout/*', 'builder/checkout')) {
                $request->session()->flash(
                    'auth_prompt',
                    'Please sign in or register an account first to use the shopping cart and proceed to checkout.'
                );
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) use ($exceptions) {
            if (! in_array($e->getStatusCode(), [405, 419], true)) {
                return null;
            }

            if ($request->is('erp', 'erp/*') && ($e->getStatusCode() === 405 || ! \Illuminate\Support\Facades\Auth::check())) {
                return $exceptions->handler->render($request, new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException());
            }

            if ($request->is('ops-access', 'ops-access/*')) {
                $expected = (string) config('erp.access_key', '');
                $provided = (string) $request->segment(2, '');
                $keyValid = strlen($expected) >= \App\Http\Middleware\VerifyErpAccessKey::MIN_KEY_LENGTH
                    && $provided !== ''
                    && hash_equals($expected, $provided);

                if ($e->getStatusCode() === 405 || ! $keyValid) {
                    return $exceptions->handler->render($request, new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException());
                }
            }

            return null;
        });
    })->create();
