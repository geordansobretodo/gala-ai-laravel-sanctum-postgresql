<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarouselImage extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'image_path',
        'sort_order',
        'valid',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): string
    {
        return url(ltrim($this->image_path, '/'));
    }
}
