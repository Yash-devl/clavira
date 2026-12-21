<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $guarded = [];

    protected $casts = ['is_primary' => 'bool'];

    protected $appends = ['navy_path'];

    /**
     * The same photo with the piece cut out onto plain midnight navy, for the
     * product page's display. Made by scripts/navy-cutouts.py into
     * public/images/navy/<file name>; photos whose cut-out came out badly have
     * none, and the page then shows the original photo framed on navy.
     */
    public function getNavyPathAttribute(): ?string
    {
        return static::navyPathFor($this->path);
    }

    public static function navyPathFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $navy = 'images/navy/'.basename($path);

        return is_file(public_path($navy)) ? $navy : null;
    }
}
