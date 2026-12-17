<?php

namespace App\Providers;

use App\Models\EvacuationPost;
use App\Models\FloodReport;
use App\Models\User;
use App\Policies\EvacuationPostPolicy;
use App\Policies\FloodReportPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth-login', function (Request $request) {
            $rawLogin = trim((string) $request->input('email', ''));
            $identifier = filter_var($rawLogin, FILTER_VALIDATE_EMAIL) !== false
                ? strtolower($rawLogin)
                : strtolower((string) (User::normalizePhone($rawLogin) ?? $rawLogin));

            return Limit::perMinute(10)->by($identifier . '|' . $request->ip());
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('auth-otp', function (Request $request) {
            $identifier = $request->session()->get('otp_user_id') ?: $request->ip();

            return Limit::perMinute(6)->by($identifier . '|' . $request->ip());
        });

        RateLimiter::for('report-submit', function (Request $request) {
            return Limit::perHour(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('public-api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('spatial-detect', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('assistant-ask', function (Request $request) {
            $user = $request->user();
            if ($user && $user->is_active) {
                return Limit::perMinute(15)->by('user:' . $user->id);
            }

            return Limit::perMinute(10)->by('ip:' . $request->ip());
        });

        RateLimiter::for('photo-view', function (Request $request) {
            return Limit::perMinute(120)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('csrf-refresh', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('auth-api', function (Request $request) {
            return Limit::perMinute(60)->by('user:' . ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('officer-action', function (Request $request) {
            return Limit::perMinute(30)->by('user:' . ($request->user()?->id ?: $request->ip()));
        });

        Gate::policy(FloodReport::class, FloodReportPolicy::class);
        Gate::policy(EvacuationPost::class, EvacuationPostPolicy::class);
    }
}
