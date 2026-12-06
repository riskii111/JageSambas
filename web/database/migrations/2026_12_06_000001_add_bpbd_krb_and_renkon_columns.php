<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->string('krb_bahaya_kelas', 20)->nullable()->after('susceptibility_level');
            $table->float('krb_bahaya_rendah_ha')->nullable()->after('krb_bahaya_kelas');
            $table->float('krb_bahaya_sedang_ha')->nullable()->after('krb_bahaya_rendah_ha');
            $table->float('krb_bahaya_tinggi_ha')->nullable()->after('krb_bahaya_sedang_ha');
            $table->float('krb_total_luas_ha')->nullable()->after('krb_bahaya_tinggi_ha');
            $table->string('krb_kapasitas_kelas', 20)->nullable()->after('krb_total_luas_ha');
            $table->float('krb_kapasitas_skor')->nullable()->after('krb_kapasitas_kelas');
            $table->string('krb_risiko_kelas', 20)->nullable()->after('krb_kapasitas_skor');
        });

        Schema::table('districts', function (Blueprint $table): void {
            $table->unsignedInteger('population_total')->nullable()->after('name');
            $table->unsignedInteger('disability_total')->nullable()->after('population_total');
            $table->string('das_zone', 30)->nullable()->after('disability_total');
        });

        Schema::table('evacuation_posts', function (Blueprint $table): void {
            $table->string('post_category', 60)->nullable()->after('name');
            $table->string('access_mode', 120)->nullable()->after('status');
            $table->string('source_note', 160)->nullable()->after('access_mode');
        });
    }

    public function down(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->dropColumn([
                'krb_bahaya_kelas',
                'krb_bahaya_rendah_ha',
                'krb_bahaya_sedang_ha',
                'krb_bahaya_tinggi_ha',
                'krb_total_luas_ha',
                'krb_kapasitas_kelas',
                'krb_kapasitas_skor',
                'krb_risiko_kelas',
            ]);
        });

        Schema::table('districts', function (Blueprint $table): void {
            $table->dropColumn(['population_total', 'disability_total', 'das_zone']);
        });

        Schema::table('evacuation_posts', function (Blueprint $table): void {
            $table->dropColumn(['post_category', 'access_mode', 'source_note']);
        });
    }
};
