<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('promos')) {
            Schema::create('promos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('owner_admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('venue_id')->nullable()->constrained('venues')->nullOnDelete();
                $table->string('name', 150);
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('banner')->nullable();
                $table->string('type', 30)->default('percentage');
                $table->unsignedInteger('value')->default(0);
                $table->unsignedInteger('max_discount')->nullable();
                $table->unsignedInteger('min_transaction')->nullable();
                $table->unsignedTinyInteger('min_hours')->nullable();
                $table->json('days')->nullable();
                $table->json('sports')->nullable();
                $table->string('start_time', 5)->nullable();
                $table->string('end_time', 5)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->unsignedInteger('quota')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->integer('priority')->default(0);
                $table->text('terms')->nullable();
                $table->string('status', 20)->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'start_date', 'end_date']);
                $table->index(['venue_id', 'status']);
            });
        }

        if (!Schema::hasTable('promo_venues')) {
            Schema::create('promo_venues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('venue_id')->constrained('venues')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['promo_id', 'venue_id']);
            });
        }

        if (!Schema::hasTable('promo_lapangans')) {
            Schema::create('promo_lapangans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['promo_id', 'lapangan_id']);
            });
        }

        if (!Schema::hasTable('promo_usages')) {
            Schema::create('promo_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('venue_id')->nullable()->constrained('venues')->nullOnDelete();
                $table->foreignId('lapangan_id')->nullable()->constrained('lapangan')->nullOnDelete();
                $table->string('status', 20)->default('reserved');
                $table->unsignedInteger('original_amount')->default(0);
                $table->unsignedInteger('discount_amount')->default(0);
                $table->unsignedInteger('final_amount')->default(0);
                $table->unsignedTinyInteger('bonus_hours')->default(0);
                $table->timestamp('applied_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->unique('booking_id');
                $table->index(['promo_id', 'status']);
            });
        }

        if (!Schema::hasTable('promo_stats')) {
            Schema::create('promo_stats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->date('stat_date');
                $table->unsignedBigInteger('impressions')->default(0);
                $table->unsignedBigInteger('detail_views')->default(0);
                $table->unsignedBigInteger('clicks')->default(0);
                $table->timestamps();

                $table->unique(['promo_id', 'stat_date']);
            });
        }

        if (!Schema::hasTable('promo_notification_logs')) {
            Schema::create('promo_notification_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(['promo_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_notification_logs');
        Schema::dropIfExists('promo_stats');
        Schema::dropIfExists('promo_usages');
        Schema::dropIfExists('promo_lapangans');
        Schema::dropIfExists('promo_venues');
        Schema::dropIfExists('promos');
    }
};
