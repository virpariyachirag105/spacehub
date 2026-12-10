<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currency_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('from_currency', 3);
            $table->char('to_currency', 3);
            $table->decimal('rate', 20, 10);
            $table->date('effective_from');
            $table->timestamps();

            $table->unique(['from_currency', 'to_currency', 'effective_from'], 'currency_rates_pair_effective_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE currency_rates ADD CONSTRAINT currency_rates_rate_check CHECK (rate > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_rates');
    }
};
