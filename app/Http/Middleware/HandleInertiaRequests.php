<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Navigation;
use App\Updates\Updater;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Page data kept in the browser history is encrypted (config inertia.history.encrypt), with the browser's
     * Web Crypto API — which exists only in a secure context: HTTPS, or localhost. On plain HTTP elsewhere
     * (a server on the office network, say) the panel would stop navigating, so there it stays unencrypted.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::encryptHistory((bool) config('inertia.history.encrypt') && self::secureContext($request));

        return parent::handle($request, $next);
    }

    public static function secureContext(Request $request): bool
    {
        $host = strtolower(trim($request->getHost(), '[]'));

        return $request->isSecure()
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.localhost');
    }

    /**
     * The props every page receives: the signed-in user, the flash messages, and the projects
     * of the sidebar and of the ⌘K palette.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name', 'Boogle'),
                'version' => app(Updater::class)->version(),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => $user->isAdmin(),
                ] : null,
            ],
            'flash' => fn (): array => array_filter([
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'status' => $request->session()->get('status'),
            ]),
            'nav' => fn (): ?array => $user ? [
                'projects' => Navigation::projects($user),
                'update_available' => $user->isAdmin() ? app(Updater::class)->available() : null,
            ] : null,
        ];
    }
}
