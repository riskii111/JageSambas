<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->string('road_access_status', 20)->default('lancar')->after('official_alert_status');
            $table->string('road_access_note', 300)->nullable()->after('road_access_status');
            $table->timestamp('road_access_updated_at')->nullable()->after('road_access_note');
            $table->unsignedInteger('vulnerable_elderly_count')->default(0)->after('road_access_updated_at');
            $table->unsignedInteger('vulnerable_toddlers_count')->default(0)->after('vulnerable_elderly_count');
            $table->unsignedInteger('vulnerable_pregnant_count')->default(0)->after('vulnerable_toddlers_count');
            $table->unsignedInteger('vulnerable_disabled_count')->default(0)->after('vulnerable_pregnant_count');
            $table->string('vulnerable_notes', 400)->nullable()->after('vulnerable_disabled_count');
            $table->timestamp('vulnerable_updated_at')->nullable()->after('vulnerable_notes');
        });

        Schema::table('flood_reports', function (Blueprint $table): void {
            $table->unsignedSmallInteger('verified_depth_cm')->nullable()->after('water_level');
            $table->string('depth_reference', 40)->nullable()->after('verified_depth_cm');
        });
    }

    public function down(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->dropColumn([
                'road_access_status',
                'road_access_note',
                'road_access_updated_at',
                'vulnerable_elderly_count',
                'vulnerable_toddlers_count',
                'vulnerable_pregnant_count',
                'vulnerable_disabled_count',
                'vulnerable_notes',
                'vulnerable_updated_at',
            ]);
        });

        Schema::table('flood_reports', function (Blueprint $table): void {
            $table->dropColumn([
                'verified_depth_cm',
                'depth_reference',
            ]);
        });
    }
};
