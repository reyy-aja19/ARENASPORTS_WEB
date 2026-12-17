<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_reschedule_requests')) {
            return;
        }

        Schema::create('booking_reschedule_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('requested_date');
            $table->string('requested_start_time', 5);
            $table->string('requested_end_time', 5);
            $table->text('note')->nullable();
            $table->string('status')->default('Menunggu');
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('processed_by_admin_id')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_reschedule_requests');
    }
};
