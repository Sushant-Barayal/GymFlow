<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'role', 'password', 'phone', 'avatar_url', 'settings'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'settings' => 'array',
        ];
    }

    public function membership(): HasOne
    {
        return $this->hasOne(Membership::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string $role): bool
    {
        $normalized = str($role)->lower()->replace(' ', '_')->value();
        $legacyRole = str((string) $this->role)->lower()->replace(' ', '_')->value();

        if ($legacyRole === $normalized) {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(function (Role $item) use ($normalized): bool {
                return str($item->slug)->lower()->replace(' ', '_')->value() === $normalized;
            });
        }

        return $this->roles()->where('slug', $normalized)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        $normalized = str($permission)->lower()->value();

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($normalized): void {
                $query->where('key', $normalized);
            })
            ->exists();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function assignRoleBySlug(string $roleSlug): void
    {
        $normalized = str($roleSlug)->lower()->replace(' ', '_')->value();

        $role = Role::query()->where('slug', $normalized)->first();

        if (! $role) {
            return;
        }

        $this->roles()->syncWithoutDetaching([$role->id]);
    }

    public function classBookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function helpTickets(): HasMany
    {
        return $this->hasMany(HelpTicket::class);
    }
}
