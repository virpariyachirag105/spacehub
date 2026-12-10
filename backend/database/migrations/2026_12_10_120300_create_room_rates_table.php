<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->unsignedBigInteger('hourly_rate');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'effective_from'], 'room_rates_room_effective_from_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE room_rates ADD CONSTRAINT room_rates_hourly_rate_check CHECK (hourly_rate > 0)');
            DB::statement('ALTER TABLE room_rates ADD CONSTRAINT room_rates_effective_window_check CHECK (effective_to IS NULL OR effective_to > effective_from)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_rates');
    }
};
