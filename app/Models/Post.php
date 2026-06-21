<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'prompt', 'caption', 'image_url', 'platforms',
        'status', 'fb_post_id', 'ig_post_id', 'result',
    ];

    protected function casts(): array
    {
        return [
            'platforms' => 'array',
            'result' => 'array',
        ];
    }
}
