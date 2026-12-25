<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * "role" and "is_active" are deliberately NOT fillable, so nobody can make
 * themselves an admin by adding role=admin to a form. Set them with forceFill().
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'google_id'];

    /** Defaults for new, unsaved users, so $user->role is never null. */
    protected $attributes = [
        'role' => 'citizen',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'assigned_to');
    }

    public function supportedComplaints(): BelongsToMany
    {
        return $this->belongsToMany(Complaint::class, 'complaint_supporters')->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isCitizen(): bool
    {
        return $this->role === UserRole::Citizen;
    }

    public function isMunicipal(): bool
    {
        return $this->role->isMunicipal();
    }

    /** Staff and admins. Usage: User::municipal()->get() */
    public function scopeMunicipal(Builder $query): void
    {
        $query->whereIn('role', [UserRole::Staff->value, UserRole::Admin->value]);
    }
}
