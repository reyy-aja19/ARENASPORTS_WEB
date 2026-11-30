<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_slots')) {
            return;
        }

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->date('slot_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->unsignedInteger('price')->default(0);
            $table->timestamps();

            $table->index(['booking_id']);
            $table->index(['slot_date', 'start_time', 'end_time']);
            $table->unique(['booking_id', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};
