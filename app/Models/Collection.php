<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    protected $guarded = [];

    /** Shop by Occasion collections carry this badge; The Edits are the rest. */
    public const OCCASION_BADGE = 'Occasion';

    /** The Edits: every collection that is not an occasion. */
    public function scopeEdits(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('badge')->orWhere('badge', '!=', self::OCCASION_BADGE));
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }
}
