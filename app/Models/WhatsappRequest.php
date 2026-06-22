<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class WhatsappRequest extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'phone', 'address', 'note', 'status'];

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
