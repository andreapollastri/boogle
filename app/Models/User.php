<?php

namespace App\Models;

use App\Audit\Audit;
use App\Audit\Audited;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements PasskeyUser
{
    use Audited;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'settings',
        'is_admin',
        'google2fa_secret',
        'google2fa_enabled_at',
        'google2fa_recovery_codes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'google2fa_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'settings' => 'array',
            'is_admin' => 'boolean',
            'google2fa_enabled_at' => 'datetime',
            'google2fa_recovery_codes' => 'array',
            'email_two_factor_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // What the account did stays in the audit log; who it was does not (GDPR, art. 17).
        static::deleted(fn (User $user) => Audit::forget($user));
    }

    /**
     * @return list<string>
     */
    public function auditExcept(): array
    {
        return ['google2fa_enabled_at', 'email_two_factor_at', 'settings'];
    }

    /**
     * The people a provider of single sign-on knows as this account.
     *
     * @return HasMany<SsoIdentity, $this>
     */
    public function ssoIdentities(): HasMany
    {
        return $this->hasMany(SsoIdentity::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_user')
            ->withPivot('is_owner')
            ->withTimestamps();
    }

    public function ownedProjects()
    {
        return $this->belongsToMany(Project::class, 'project_user')
            ->wherePivot('is_owner', true)
            ->withTimestamps();
    }

    public function projectGroups()
    {
        return $this->hasMany(ProjectGroup::class);
    }

    public function assignedGroups(): BelongsToMany
    {
        return $this->belongsToMany(ProjectGroup::class, 'project_group_user')
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function visibleGroupsQuery(): Builder
    {
        if ($this->isAdmin()) {
            return ProjectGroup::query();
        }

        return ProjectGroup::query()->where(function (Builder $query): void {
            $query->where('user_id', $this->id)
                ->orWhereIn('id', $this->assignedGroups()->select('project_groups.id'));
        });
    }

    public function accessibleProjectsQuery(): Builder
    {
        if ($this->isAdmin()) {
            return Project::query();
        }

        return Project::query()->where(function (Builder $query): void {
            $query->whereHas('users', fn (Builder $q) => $q->where('users.id', $this->id))
                ->orWhereIn('group_id', $this->visibleGroupsQuery()->select('project_groups.id'));
        });
    }

    public function canAccessProject(Project $project): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->accessibleProjectsQuery()
            ->where('projects.id', $project->id)
            ->exists();
    }

    public function ownsProject(Project $project): bool
    {
        return $project->users()
            ->where('users.id', $this->id)
            ->wherePivot('is_owner', true)
            ->exists();
    }

    /**
     * @return array{mail: bool, snooze_minutes: int}
     */
    public function notificationSettings(): array
    {
        $defaults = ['mail' => true, 'snooze_minutes' => 15];

        return array_merge($defaults, ($this->settings['notifications'] ?? []));
    }

    public function wantsMail(): bool
    {
        return (bool) ($this->notificationSettings()['mail'] ?? true);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->google2fa_secret) && $this->google2fa_enabled_at !== null;
    }

    /**
     * Codes by email as the second factor (when there is no authenticator app, or instead of it).
     */
    public function usesEmailCodes(): bool
    {
        return $this->email_two_factor_at !== null;
    }

    /**
     * Any second factor: an authenticator app, a passkey or security key, or codes by email.
     */
    public function hasSecondFactor(): bool
    {
        return $this->hasTwoFactorEnabled() || $this->usesEmailCodes() || $this->passkeys()->exists();
    }

    /**
     * New one-time recovery codes for two-factor sign-in: stored hashed, returned in clear once.
     *
     * @return list<string>
     */
    public function regenerateRecoveryCodes(int $count = 8): array
    {
        $codes = collect(range(1, $count))
            ->map(fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();

        $this->forceFill([
            'google2fa_recovery_codes' => array_map(fn (string $code): string => Hash::make($code), $codes),
        ])->save();

        return $codes;
    }

    public function recoveryCodesLeft(): int
    {
        return count($this->google2fa_recovery_codes ?? []);
    }

    /**
     * Use a recovery code: true when it matches one that was not used yet, which is then spent.
     */
    public function useRecoveryCode(string $code): bool
    {
        $code = Str::lower(trim($code));
        $hashes = $this->google2fa_recovery_codes ?? [];

        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && Hash::check($code, $hash)) {
                unset($hashes[$index]);
                $this->forceFill(['google2fa_recovery_codes' => array_values($hashes)])->save();

                return true;
            }
        }

        return false;
    }
}
