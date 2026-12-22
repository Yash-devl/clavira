<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Jewellery care guides, news and events, published by staff (website plan task 25). */
class Post extends Model
{
    public const TYPES = ['care' => 'Jewellery Care', 'news' => 'News', 'event' => 'Events'];

    protected $guarded = [];

    protected $casts = [
        'event_date' => 'date',
        'published_at' => 'datetime',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
