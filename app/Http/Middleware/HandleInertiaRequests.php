<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Navigation;
use App\Updates\Updater;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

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
