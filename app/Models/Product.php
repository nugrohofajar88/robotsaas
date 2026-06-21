<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'category_id', 'nama_produk', 'harga', 'keterangan', 'qty'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'qty' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
