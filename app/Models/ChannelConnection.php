<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ChannelConnection extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'channel', 'driver', 'external_id',
        'access_token', 'token_expires_at', 'app_secret',
        'webhook_secret', 'meta', 'is_active',
    ];

    protected $hidden = ['access_token', 'app_secret', 'webhook_secret'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
            'token_expires_at' => 'datetime',
            'meta' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** Token mendekati kedaluwarsa (mis. IG 60 hari → refresh 10 hari sebelumnya). */
    public function isExpiring(int $days = 10): bool
    {
        return $this->token_expires_at !== null
            && $this->token_expires_at->isBefore(now()->addDays($days));
    }

    /**
     * Cari koneksi dari ID eksternal payload webhook (lintas tenant).
     * Sengaja melewati global scope karena tenant belum di-resolve di titik ini.
     */
    public function scopeForExternalId(Builder $query, string $channel, string $externalId): Builder
    {
        return $query->withoutGlobalScope('tenant')
            ->where('channel', $channel)
            ->where('external_id', $externalId);
    }
}
