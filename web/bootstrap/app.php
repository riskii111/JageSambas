<?php

use App\Http\Middleware\TrustProxiesFromConfig;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(TrustProxies::class, TrustProxiesFromConfig::class);
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $renderCsrfMismatch = static function (Request $request) {
            $message = 'Sesi halaman telah diperbarui. Silakan coba kirim ulang.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => $message], 419);
            }

            return redirect()->back()
                ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
                ->with('error', $message);
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($renderCsrfMismatch) {
            return $renderCsrfMismatch($request);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($renderCsrfMismatch) {
            if ($e->getStatusCode() === 419 || $e->getPrevious() instanceof TokenMismatchException) {
                return $renderCsrfMismatch($request);
            }

            return null;
        });
    })->create();
