<?php

use App\Http\Middleware\EnsureTwoFactorChallengePassed;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\McpAccess;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'twofactor' => EnsureTwoFactorChallengePassed::class,
            'ability' => CheckForAnyAbility::class,
            'mcp' => McpAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // AI clients get JSON from the MCP server, never the sign-in page.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('mcp', 'mcp/*') || $request->expectsJson());

        // Errors of the panel are pages of the panel, in its look, instead of the framework's.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if (app()->hasDebugModeEnabled() && $status >= 500) {
                return $response;
            }

            if (! in_array($status, [403, 404, 429, 500, 503], true) || $request->expectsJson() && ! $request->header('X-Inertia')) {
                return $response;
            }

            if ($request->is('api/*', 'mcp', 'mcp/*')) {
                return $response;
            }

            return Inertia::render('error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
