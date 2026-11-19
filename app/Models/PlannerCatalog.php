<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlannerCatalog extends Model
{
    protected $table = 'planner_catalog';

    protected $fillable = [
        'location',
        'itinerary',
        'recommendations',
        'valid',
    ];

    protected function casts(): array
    {
        return [
            'itinerary' => 'array',
            'recommendations' => 'array',
            'valid' => 'boolean',
        ];
    }
}
