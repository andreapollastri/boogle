<?php

namespace App\Providers;

use App\Audit\AccessEventSubscriber;
use App\Auth\SecondFactor;
use App\Http\Responses\PasskeyLoginResponse;
use App\Mcp\McpScope;
use App\Models\SsoProvider;
use App\Models\User;
use App\Sso\EndProviderSession;
use App\Updates\Updater;
use App\Updates\UpdateState;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Updater::class, fn (): Updater => new Updater(new UpdateState((string) config('updates.state'))));

        // One per request: who is calling the MCP server, and the project the endpoint is bound to.
        $this->app->scoped(McpScope::class);

        // After a passkey sign-in there is no second step: the passkey was both factors.
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);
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

        // The MCP server, per token owner.
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(max(1, (int) config('boogle.mcp.per_minute', 120)))->by('mcp|'.($request->user()?->id ?: $request->ip())));

        // The second step after the password, by authenticator app, passkey or email.
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by(($request->session()->get(SecondFactor::USER) ?? '').'|'.$request->ip()));

        // Sign-ins, failed attempts and every change to the ways of getting in: the audit log.
        Event::subscribe(AccessEventSubscriber::class);

        // People who came through a provider set up for it are signed out there too.
        Event::listen(Logout::class, EndProviderSession::class);

        // "Single sign-on only" keeps passkeys, like passwords, for administrators alone.
        Passkeys::authorizeLoginUsing(fn (Request $request, PasskeyUser $user): bool => ! SsoProvider::isTheOnlyWayIn() || ($user instanceof User && $user->isAdmin()));
    }
}
