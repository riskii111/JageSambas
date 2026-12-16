<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->unsignedInteger('affected_houses_count')->default(0)->after('vulnerable_updated_at');
            $table->unsignedInteger('affected_kk_count')->default(0)->after('affected_houses_count');
            $table->unsignedInteger('affected_people_count')->default(0)->after('affected_kk_count');
            $table->timestamp('impact_updated_at')->nullable()->after('affected_people_count');
        });
    }

    public function down(): void
    {
        Schema::table('villages', function (Blueprint $table): void {
            $table->dropColumn([
                'affected_houses_count',
                'affected_kk_count',
                'affected_people_count',
                'impact_updated_at',
            ]);
        });
    }
};
