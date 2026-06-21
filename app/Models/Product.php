<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'category_id', 'nama_produk', 'harga', 'keterangan', 'qty', 'image_path'];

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

    /** URL publik foto produk (disk public_uploads), atau null. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public_uploads')->url($this->image_path) : null;
    }
}
