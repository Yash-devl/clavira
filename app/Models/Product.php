<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'base_price' => 'float',
        'metal_value' => 'float',
        'making_charge' => 'float',
        'stone_value' => 'float',
        'gross_weight_g' => 'float',
        'net_weight_g' => 'float',
        'diamond_carats' => 'float',
        'diamond_rate_per_ct' => 'float',
        'diamond_count' => 'integer',
        'other_stone_weight' => 'float',
        'other_stone_value' => 'float',
        'making_pct' => 'float',
        'rhodium_charge' => 'float',
        'certificate_charge' => 'float',
        'other_charge' => 'float',
        'is_jadau' => 'bool',
        'igi_certified' => 'bool',
        'bis_hallmarked' => 'bool',
        'featured' => 'bool',
        'active' => 'bool',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->where('active', true);
    }

    /** Unfiltered variants — admin management needs inactive rows too. */
    public function allVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function primaryImage(): ?string
    {
        $img = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

        return $img?->path;
    }

    /**
     * The photo shoppers see on cards: the primary photo cut out onto its dark stage,
     * else of the product's next photo that has one, else the plain primary.
     */
    public function displayImage(): ?string
    {
        $primary = $this->primaryImage();
        $ordered = collect([$primary])->merge($this->images->sortBy('sort_order')->pluck('path'));
        foreach ($ordered as $path) {
            if ($stage = ProductImage::stagePathFor($path)) {
                return $stage;
            }
        }

        return $primary;
    }

    public function displayImageIsOnStage(): bool
    {
        return str_starts_with((string) $this->displayImage(), 'images/stage/');
    }
}
