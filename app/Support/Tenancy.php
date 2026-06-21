<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Menyimpan tenant aktif untuk request/job saat ini.
 * Di-resolve dari user login (dashboard) ATAU payload webhook (channel).
 * Dipakai oleh trait BelongsToTenant untuk men-scope semua query domain.
 */
class Tenancy
{
    protected ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    public function forget(): void
    {
        $this->tenant = null;
    }

    /** Jalankan callback dalam konteks tenant tertentu lalu kembalikan konteks semula. */
    public function run(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
