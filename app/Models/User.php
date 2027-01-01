<?php

namespace App\Models;

use App\Enums\StaffRole;
use App\Support\Access\SuperAdminGuard;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'job_title', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes;

    use HasRoles {
        removeRole as protected spatieRemoveRole;
        syncRoles as protected spatieSyncRoles;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Backstop for code paths that bypass the staff actions.
        static::updating(function (User $user) {
            if ($user->isDirty('is_active') && ! $user->is_active && SuperAdminGuard::isLastActiveSuperAdmin($user)) {
                throw \App\Exceptions\LastSuperAdminException::make();
            }
        });

        static::deleting(function (User $user) {
            if (SuperAdminGuard::isLastActiveSuperAdmin($user)) {
                throw \App\Exceptions\LastSuperAdminException::make();
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ! $this->trashed() && $this->roles()->exists();
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    /** True once the staff member has signed in at least once. */
    public function hasSignedIn(): bool
    {
        return $this->last_login_at !== null;
    }

    /**
     * Staff list status: "Invited" from when the invite email is sent until
     * the first sign-in, then "Active". Deactivated accounts say so plainly.
     */
    public function staffStatus(): string
    {
        if (! $this->is_active) {
            return 'Deactivated';
        }

        return $this->hasSignedIn() ? 'Active' : 'Invited';
    }

    public function staffStatusColor(): string
    {
        return match ($this->staffStatus()) {
            'Active' => 'success',
            'Invited' => 'warning',
            default => 'danger',
        };
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(StaffRole::SuperAdmin->value);
    }

    public function isActiveSuperAdmin(): bool
    {
        return $this->is_active && ! $this->trashed() && $this->isSuperAdmin();
    }

    public function syncRoles(...$roles): static
    {
        return SuperAdminGuard::protect(fn () => $this->spatieSyncRoles(...$roles));
    }

    public function removeRole(...$role): static
    {
        return SuperAdminGuard::protect(fn () => $this->spatieRemoveRole(...$role));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('staff')
            ->logOnly(['name', 'job_title', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
