<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flood_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('water_level')->default('selutut');
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->json('ai_extracted_json')->nullable();
            $table->boolean('is_duplicate_suspected')->default(false);
            $table->string('status')->default('menunggu_verifikasi');
            $table->text('verifier_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['village_id', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE flood_reports ADD COLUMN geom geometry(Point, 4326)');
            DB::statement('CREATE INDEX flood_reports_geom_idx ON flood_reports USING GIST (geom)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('flood_reports');
    }
};
