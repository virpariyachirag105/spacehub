<?php

use App\Enums\BookingStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('room_rate_id')->constrained('room_rates')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('booked_by_name', 150);
            $table->dateTime('start_time', 6);
            $table->dateTime('end_time', 6);
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedBigInteger('hourly_rate_snapshot');
            $table->unsignedBigInteger('total_price');
            $table->char('currency', 3);
            $table->string('status', 20)->default(BookingStatus::Confirmed->value);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status', 'start_time', 'end_time'], 'bookings_room_status_window_idx');
            $table->index(['location_id', 'start_time', 'status'], 'bookings_location_start_status_idx');
            $table->index('room_rate_id', 'bookings_room_rate_idx');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_time_order_check CHECK (end_time > start_time)');
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_duration_check CHECK (duration_minutes > 0 AND duration_minutes <= 240)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
