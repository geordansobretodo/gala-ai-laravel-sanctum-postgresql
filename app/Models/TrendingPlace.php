<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrendingPlace extends Model
{
    protected $fillable = [
        'trend_place_name',
        'trend_place_address',
        'description',
        'photo_path',
        'rating',
        'sort_order',
        'valid',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): string
    {
        return url(ltrim($this->photo_path, '/'));
    }
}
