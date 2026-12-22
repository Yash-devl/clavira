<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A "make a new design" or jewellery-makeover request (website plan tasks 17, 24). */
class DesignRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'photos' => 'array',
        'approx_weight_g' => 'float',
        'quote_amount' => 'float',
        'quote_valid_until' => 'date',
    ];
}
