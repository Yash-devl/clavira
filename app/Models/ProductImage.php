<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $guarded = [];

    protected $casts = ['is_primary' => 'bool'];

    protected $appends = ['stage_path'];

    /**
     * The same photo with the piece cut out onto a dark stage (see scripts/piece-stage.py), for the
     * product page's display. Made by scripts/piece-stage.py into
     * public/images/stage/<file name>; photos whose cut-out came out badly have
     * none, and the page then shows the original photo framed on the stage.
     */
    public function getStagePathAttribute(): ?string
    {
        return static::stagePathFor($this->path);
    }

    public static function stagePathFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $stage = 'images/stage/'.basename($path);

        return is_file(public_path($stage)) ? $stage : null;
    }
}
