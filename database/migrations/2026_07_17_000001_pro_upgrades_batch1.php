<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Verified-buyer flag on reviews — set true when the reviewer's email
        // has a real (paid+) order containing the product being reviewed.
        // Guarded: the 2026-08-21 deploy died at migrate and was never root-caused.
        // Live has none of the later migrations, so this file is where it stopped or
        // never started — and MySQL DDL is not transactional, so either half of it
        // may already exist there.
        if (! Schema::hasColumn('reviews', 'verified')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->boolean('verified')->default(false)->after('status');
            });
        }

        // Repair / restoration service intake (on-brand for Jadau/Kundan heirlooms).
        if (Schema::hasTable('repair_requests')) {
            return;
        }
        Schema::create('repair_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('photo_path')->nullable();          // uploaded photo of the piece
            $table->text('message');
            $table->string('status', 16)->default('new');      // new|reviewing|quoted|done|cancelled
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_requests');
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('verified');
        });
    }
};
