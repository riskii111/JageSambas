<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('warga')->after('password'); // warga | operator_desa | admin_bpbd
            $table->string('phone', 30)->nullable()->after('role');
            $table->foreignId('village_id')->nullable()->after('phone')->constrained('villages')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('village_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('village_id');
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};
