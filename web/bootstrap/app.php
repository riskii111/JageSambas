<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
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
        $trustedRaw = (string) env('TRUSTED_PROXIES', '*');
        $trustedProxies = $trustedRaw === '*' || trim($trustedRaw) === ''
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $trustedRaw)), static fn (string $p): bool => $p !== ''));

        $middleware->trustProxies(at: $trustedProxies);
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleExpiredSession = static function (Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman telah diperbarui. Silakan ulangi aksi Anda.',
                ], 419);
            }

            if ($request->is('logout')) {
                if (! auth()->check()) {
                    return redirect()->route('public.map');
                }

                return redirect()
                    ->back(fallback: route('public.map'))
                    ->with('error', 'Sesi halaman baru saja diperbarui. Silakan klik Keluar sekali lagi.');
            }

            if ($request->is('login')) {
                return redirect()
                    ->route('login')
                    ->withInput($request->only(['email', 'officer_id', 'login_mode']))
                    ->with('error', 'Sesi halaman masuk telah diperbarui. Silakan klik Masuk kembali.');
            }

            return redirect()
                ->back(fallback: route('public.map'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', 'Sesi halaman telah diperbarui otomatis. Silakan kirim ulang.');
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleExpiredSession) {
            return $handleExpiredSession($request);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($handleExpiredSession) {
            if ($e->getStatusCode() === 419) {
                return $handleExpiredSession($request);
            }

            return null;
        });
    })->create();
