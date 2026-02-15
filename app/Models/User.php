<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasUuid;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuid;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];

    protected $hidden = [
        'id',
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ───── Relaciones ─────

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
                    ->withPivot('is_owner')
                    ->withTimestamps();
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    // ───── Helpers ─────

    public function hasAccessToCompany(string $companyUuid): bool
    {
        return $this->companies()->where('companies.uuid', $companyUuid)->exists();
    }

    public function isOwnerOf(string $companyUuid): bool
    {
        return $this->companies()
                    ->where('companies.uuid', $companyUuid)
                    ->wherePivot('is_owner', true)
                    ->exists();
    }

    public function getCompaniesForApi(): array
    {
        return $this->companies->map(fn (Company $company) => [
            'uuid'     => $company->uuid,
            'name'     => $company->name,
            'slug'     => $company->slug,
            'is_owner' => (bool) $company->pivot->is_owner,
        ])->toArray();
    }
}