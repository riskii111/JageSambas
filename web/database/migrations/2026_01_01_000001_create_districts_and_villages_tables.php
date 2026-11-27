<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
            $table->string('code_adm4', 30)->unique();
            $table->string('name');
            $table->boolean('is_coastal')->default(false);
            $table->string('susceptibility_level')->default('sedang'); // rendah | sedang | tinggi
            $table->string('official_alert_status')->default('normal'); // normal | waspada | siaga | awas
            $table->string('weather_summary')->nullable();
            $table->string('tide_summary')->nullable();
            $table->timestamp('weather_fetched_at')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villages');
        Schema::dropIfExists('districts');
    }
};
