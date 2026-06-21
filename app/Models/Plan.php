<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'price', 'limits', 'is_active'];

    protected function casts(): array
    {
        return [
            'limits' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    /** Ambil nilai limit tertentu; null = unlimited. */
    public function limit(string $key): ?int
    {
        return $this->limits[$key] ?? null;
    }
}
