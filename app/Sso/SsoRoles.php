<?php

namespace App\Sso;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * What a person may do in Boogle, as single sign-on sees it: `admin` (everything, people included)
 * or `member` (the projects of their groups).
 */
final class SsoRoles
{
    public const string ADMIN = 'admin';

    public const string MEMBER = 'member';

    public static function supported(): bool
    {
        return true;
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::ADMIN, self::MEMBER];
    }

    public static function fallback(): string
    {
        return self::MEMBER;
    }

    public static function existing(?string $role): ?string
    {
        return in_array($role, self::all(), true) ? $role : null;
    }

    public static function current(User $user): string
    {
        return $user->isAdmin() ? self::ADMIN : self::MEMBER;
    }

    public static function assign(User $user, string $role): void
    {
        $user->forceFill(['is_admin' => $role === self::ADMIN])->save();
    }

    /**
     * @param  array{name: string, email: string}  $attributes
     */
    public static function create(array $attributes, string $role): User
    {
        $user = new User($attributes);
        // Nobody knows this password: the account is used through the provider, or after a reset.
        $user->password = Str::password(40);
        $user->is_admin = $role === self::ADMIN;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public static function isLastAdministrator(User $user): bool
    {
        return $user->isAdmin() && User::query()->where('is_admin', true)->count() <= 1;
    }

    public static function isBlocked(User $user): bool
    {
        return false;
    }
}
