<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlannerOption extends Model
{
    protected $fillable = [
        'type',
        'value',
        'sort_order',
        'valid',
    ];
}
