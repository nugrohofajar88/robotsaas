<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'name', 'slug', 'status', 'plan_id', 'trial_ends_at',
        'brand_name', 'brand_description', 'brand_persona',
        'chat_persona', 'ai_paused',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'ai_paused' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function channelConnections(): HasMany
    {
        return $this->hasMany(ChannelConnection::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function whatsappRequests(): HasMany
    {
        return $this->hasMany(WhatsappRequest::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Nama brand untuk AI/UI — pakai brand_name bila diisi, jika tidak nama tenant. */
    public function brandName(): string
    {
        return trim((string) $this->brand_name) ?: $this->name;
    }
}
