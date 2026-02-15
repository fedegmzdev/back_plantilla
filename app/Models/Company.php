<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasUuid;

class Company extends Model
{
    use HasFactory, HasUuid;

    protected $hidden = [
        'id',
    ];

    protected $fillable = [
        'name',
        'slug',
        'rfc',
        'address',
        'phone',
        'email',
        'logo_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // ───── Relaciones ─────

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
                    ->withPivot('is_owner')
                    ->withTimestamps();
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    // ───── Scopes ─────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}