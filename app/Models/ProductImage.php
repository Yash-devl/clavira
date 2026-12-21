<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $guarded = [];

    protected $casts = ['is_primary' => 'bool'];

    protected $appends = ['marble_path'];

    /**
     * The same photo with the piece cut out onto the site's rose marble, for the
     * product page's display. Made by scripts/marble-pieces.py into
     * public/images/marble/<file name>; photos whose cut-out came out badly have
     * none, and the page then shows the original photo framed on marble.
     */
    public function getMarblePathAttribute(): ?string
    {
        return static::marblePathFor($this->path);
    }

    public static function marblePathFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $marble = 'images/marble/'.basename($path);

        return is_file(public_path($marble)) ? $marble : null;
    }
}
