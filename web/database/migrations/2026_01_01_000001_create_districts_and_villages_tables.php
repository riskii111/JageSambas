<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isPgsql = DB::connection()->getDriverName() === 'pgsql';
        if ($isPgsql) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');
        }

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
            $table->string('pcode_bps', 30)->nullable()->index();
            $table->string('code_adm4', 30)->unique();
            $table->string('name');
            $table->boolean('is_coastal')->default(false);
            $table->decimal('elevasi_m', 7, 2)->nullable();
            $table->decimal('slope_deg', 6, 2)->nullable();
            $table->decimal('jarak_sungai_m', 9, 2)->nullable();
            $table->decimal('susceptibility_score', 5, 3)->nullable()->default(null);
            $table->decimal('high_risk_area_pct', 5, 1)->nullable()->default(null);
            $table->string('susceptibility_level')->nullable()->default(null); // null = Belum dianalisis
            $table->string('official_alert_status')->default('normal'); // normal | waspada | siaga | awas (manual BPBD)
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->longText('boundary_geojson')->nullable();
            $table->timestamps();
        });

        if ($isPgsql) {
            DB::statement('ALTER TABLE villages ADD COLUMN geom geometry(MultiPolygon, 4326)');
            DB::statement('CREATE INDEX villages_geom_idx ON villages USING GIST (geom)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('villages');
        Schema::dropIfExists('districts');
    }
};
