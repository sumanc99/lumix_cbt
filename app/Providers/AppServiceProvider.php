<?php

namespace App\Providers;

use App\Http\Middleware\EnsureActiveCbtSession;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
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
        Model::preventLazyLoading(! $this->app->isProduction());

        RateLimiter::for('cbt-access-code', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('cbt-answer-save', function (Request $request): Limit {
            $key = ($request->session()->get(EnsureActiveCbtSession::SESSION_ACCESS_CODE_KEY) ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(120)->by($key);
        });

        RateLimiter::for('cbt-submit', function (Request $request): Limit {
            $key = ($request->session()->get(EnsureActiveCbtSession::SESSION_ACCESS_CODE_KEY) ?? 'guest').'|'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });
    }
}
