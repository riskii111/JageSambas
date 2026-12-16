<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_flood_impacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->date('impact_date');
            $table->unsignedInteger('affected_houses_count')->default(0);
            $table->unsignedInteger('affected_kk_count')->default(0);
            $table->unsignedInteger('affected_people_count')->default(0);
            $table->unsignedInteger('evacuees_count')->default(0);
            $table->string('status', 20)->default('aktif');
            $table->string('notes', 400)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['village_id', 'impact_date']);
            $table->index(['impact_date', 'status']);
        });

        // Migrasi data dampak aktif yang sudah pernah diinput sebelumnya ke riwayat per tanggal
        $existingVillages = DB::table('villages')
            ->where(function ($q): void {
                $q->where('affected_houses_count', '>', 0)
                    ->orWhere('affected_kk_count', '>', 0)
                    ->orWhere('affected_people_count', '>', 0);
            })
            ->get(['id', 'affected_houses_count', 'affected_kk_count', 'affected_people_count', 'impact_updated_at']);

        $now = now();
        foreach ($existingVillages as $v) {
            $impactDate = $v->impact_updated_at
                ? \Carbon\Carbon::parse($v->impact_updated_at)->timezone('Asia/Jakarta')->toDateString()
                : $now->copy()->timezone('Asia/Jakarta')->toDateString();

            DB::table('village_flood_impacts')->insertOrIgnore([
                'village_id' => $v->id,
                'impact_date' => $impactDate,
                'affected_houses_count' => (int) $v->affected_houses_count,
                'affected_kk_count' => (int) $v->affected_kk_count,
                'affected_people_count' => (int) $v->affected_people_count,
                'evacuees_count' => 0,
                'status' => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('village_flood_impacts');
    }
};
