<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flood_reports', function (Blueprint $table): void {
            $table->index(['status', 'updated_at'], 'flood_reports_status_updated_idx');
        });

        Schema::table('weather_observations', function (Blueprint $table): void {
            $table->index(['fetched_at', 'forecast_time', 'rainfall_mm'], 'weather_obs_fetched_forecast_rain_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['read_at', 'created_at'], 'notifications_read_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_read_created_idx');
        });

        Schema::table('weather_observations', function (Blueprint $table): void {
            $table->dropIndex('weather_obs_fetched_forecast_rain_idx');
        });

        Schema::table('flood_reports', function (Blueprint $table): void {
            $table->dropIndex('flood_reports_status_updated_idx');
        });
    }
};
