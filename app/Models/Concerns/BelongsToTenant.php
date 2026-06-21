<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pasang di setiap model domain (Contact, Conversation, Message, ...).
 * - Global scope: semua query otomatis ter-filter ke tenant aktif.
 * - Auto-isi tenant_id saat membuat record baru.
 *
 * Lewati scope saat resolve tenant (mis. di webhook) dengan ->withoutGlobalScope('tenant').
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenancy = app(Tenancy::class);

            if ($tenancy->check()) {
                $builder->where(
                    $builder->getModel()->getTable().'.tenant_id',
                    $tenancy->id()
                );
            }
        });

        static::creating(function ($model) {
            $tenancy = app(Tenancy::class);

            if (empty($model->tenant_id) && $tenancy->check()) {
                $model->tenant_id = $tenancy->id();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
