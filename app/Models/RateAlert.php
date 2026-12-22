<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** "Tell me when 22K reaches ₹X" (website plan task 19). One message, then it switches off. */
class RateAlert extends Model
{
    protected $guarded = [];

    protected $hidden = ['token'];

    protected $casts = [
        'target_rate' => 'float',
        'triggered_rate' => 'float',
        'consent_at' => 'datetime',
        'triggered_at' => 'datetime',
        'weekly_updates' => 'bool',
        'offers' => 'bool',
        'active' => 'bool',
    ];
}
