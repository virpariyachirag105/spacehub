<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('host')->nullable();
            $table->string('ip')->nullable();
            $table->longText('api_request_object')->nullable();
            $table->longText('api_response_object')->nullable();
            $table->string('api_url', 1000);
            $table->decimal('duration', 10, 2)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
