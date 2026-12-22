<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website plan step 2: the fields the pricing engine needs.
 *
 * ADDITIVE ONLY — every column is new and nullable (or has a default), nothing
 * existing is renamed, changed or dropped, so it is safe for `migrate --force`
 * on the live database. down() removes only what up() added.
 */
return new class extends Migration
{
    private const PRODUCT_COLUMNS = [
        'range', 'product_code', 'gender', 'occasion', 'metal_type', 'net_weight_g',
        'diamond_shape', 'diamond_colour', 'diamond_clarity', 'diamond_count', 'diamond_carats',
        'diamond_fancy_colour', 'diamond_rate_per_ct', 'other_stone_type', 'other_stone_weight',
        'other_stone_value', 'making_pct', 'rhodium_charge', 'certificate_charge', 'other_charge',
        'other_charge_note', 'hover_video', 'in_hand_image',
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Identity. The range is stored apart from the code, so renaming a
            // range never changes a code (e.g. RG-ENG-SOL-18Y-0001).
            $table->string('range', 30)->nullable()->index();
            $table->string('product_code', 40)->nullable()->unique();
            $table->string('gender', 10)->nullable();
            $table->string('occasion', 60)->nullable();

            // Metal. metal_type: gold | silver (null = gold, as every piece today is).
            $table->string('metal_type', 10)->nullable();
            $table->decimal('net_weight_g', 9, 3)->nullable();

            // Diamonds. Origin is the existing diamond_type column.
            $table->string('diamond_shape', 30)->nullable();
            $table->string('diamond_colour', 20)->nullable();
            $table->string('diamond_clarity', 20)->nullable();
            $table->unsignedSmallInteger('diamond_count')->nullable();
            $table->decimal('diamond_carats', 8, 3)->nullable();
            $table->string('diamond_fancy_colour', 30)->nullable();
            // Per-carat rate for this piece, until the diamond rate chart exists.
            $table->decimal('diamond_rate_per_ct', 12, 2)->nullable();

            // Other stones.
            $table->string('other_stone_type', 60)->nullable();
            $table->decimal('other_stone_weight', 8, 3)->nullable();
            $table->decimal('other_stone_value', 12, 2)->nullable();

            // Charges. making_pct overrides the range's percentage.
            $table->decimal('making_pct', 5, 2)->nullable();
            $table->decimal('rhodium_charge', 10, 2)->nullable();
            $table->decimal('certificate_charge', 10, 2)->nullable();
            $table->decimal('other_charge', 10, 2)->nullable();
            $table->string('other_charge_note', 120)->nullable();

            // Media.
            $table->string('hover_video')->nullable();
            $table->string('in_hand_image')->nullable();
        });

        Schema::table('gold_rates', function (Blueprint $table) {
            // Fine silver (999) per gram, entered alongside gold.
            $table->decimal('rate_silver', 10, 2)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            // The price is held for 15 minutes once payment starts.
            $table->timestamp('price_locked_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('price_locked_until'));
        Schema::table('gold_rates', fn (Blueprint $table) => $table->dropColumn('rate_silver'));
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['product_code']);
            $table->dropIndex(['range']);
            $table->dropColumn(self::PRODUCT_COLUMNS);
        });
    }
};
