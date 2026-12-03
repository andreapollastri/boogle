<?php

namespace App\Providers;

use App\Updates\Updater;
use App\Updates\UpdateState;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Updater::class, fn (): Updater => new Updater(new UpdateState((string) config('updates.state'))));
    }

    public function boot(): void
    {
        Password::defaults(fn (): Password => Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised());

        // Reports from the monitored apps, per project key.
        RateLimiter::for('ingest', fn (Request $request) => Limit::perMinute(max(1, (int) config('boogle.ingest.per_minute', 600)))
            ->by('ingest|'.(string) $request->input('key', $request->ip()))
            ->response(fn () => response()->json(['error' => 'Too many reports: slow down.'], 429)));

        // The admin API, per token.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}
