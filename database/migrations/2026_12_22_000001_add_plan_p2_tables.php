<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website plan P2: custom design / makeover requests, gold-rate alerts, bank
 * offers, and care / news / event posts.
 *
 * ADDITIVE ONLY: four new tables, nothing existing is touched. down() drops
 * only these tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Task 17 (custom design) and task 24 (makeover).
        Schema::create('design_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 12)->default('custom');           // custom | makeover
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('jewellery_type', 40)->nullable();
            $table->string('metal', 20)->nullable();
            $table->unsignedTinyInteger('purity')->nullable();
            $table->string('colour', 20)->nullable();
            $table->decimal('approx_weight_g', 8, 2)->nullable();
            $table->string('diamond_origin', 12)->nullable();        // lab_grown | natural | none
            $table->string('diamond_size', 40)->nullable();
            $table->unsignedInteger('budget')->nullable();
            $table->text('details')->nullable();
            $table->json('photos')->nullable();
            $table->string('status', 16)->default('new');            // new | costing | quoted | accepted | closed
            $table->decimal('quote_amount', 12, 2)->nullable();
            $table->date('quote_valid_until')->nullable();
            $table->text('staff_notes')->nullable();
            $table->timestamps();
            $table->index(['kind', 'status']);
        });

        // Task 19.
        Schema::create('rate_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('channel', 10)->default('email');         // email | whatsapp
            $table->unsignedTinyInteger('karat')->default(22);       // 22 | 24
            $table->decimal('target_rate', 10, 2);
            $table->timestamp('consent_at');
            $table->boolean('weekly_updates')->default(false);
            $table->boolean('offers')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamp('triggered_at')->nullable();
            $table->decimal('triggered_rate', 10, 2)->nullable();
            $table->string('token', 40)->unique();
            $table->timestamps();
            $table->index(['active', 'karat']);
        });

        // Task 23.
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('bank')->nullable();
            $table->text('description')->nullable();
            $table->text('terms')->nullable();
            $table->string('code', 40)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Task 25.
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->default('news');             // care | news | event
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body')->nullable();
            $table->string('image')->nullable();
            $table->date('event_date')->nullable();
            $table->string('event_place')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('rate_alerts');
        Schema::dropIfExists('design_requests');
    }
};
