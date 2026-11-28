<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->timestamp('forecast_time')->index();
            $table->string('weather_condition', 80);
            $table->decimal('rainfall_mm', 7, 2)->default(0);
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->unsignedInteger('humidity_pct')->nullable();
            $table->decimal('tide_level_cm', 7, 2)->nullable();
            $table->string('tide_note')->nullable();
            $table->string('source', 100)->default('BMKG');
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['village_id', 'forecast_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_observations');
    }
};
