<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // is_super_admin is deliberately not fillable.
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_super_admin' => false, 'must_change_password' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)->withPivot('role')->withTimestamps();
    }

    /** The company this user works in. The MVP allows one membership per user. */
    public function currentCompany(): ?Company
    {
        return $this->companies()->orderBy('company_user.id')->first();
    }

    public function isOwnerOf(?int $companyId): bool
    {
        return $companyId !== null
            && $this->companies()->whereKey($companyId)->wherePivot('role', 'owner')->exists();
    }
}
