<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->unsignedTinyInteger('bpbd_flood_years_count')->default(0)->after('krb_risiko_kelas');
            $table->json('bpbd_flood_years_json')->nullable()->after('bpbd_flood_years_count');
            $table->string('bpbd_flood_types', 60)->nullable()->after('bpbd_flood_years_json');
        });
    }

    public function down(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->dropColumn([
                'bpbd_flood_years_count',
                'bpbd_flood_years_json',
                'bpbd_flood_types',
            ]);
        });
    }
};
