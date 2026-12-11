<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flood_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('flood_reports', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('flood_reports', 'resolved_by')) {
                $table->foreignId('resolved_by')->nullable()->after('resolved_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('evacuation_posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('evacuation_posts', 'address')) {
                $table->string('address', 255)->nullable()->after('name');
            }
            if (! Schema::hasColumn('evacuation_posts', 'phone')) {
                $table->string('phone', 40)->nullable()->after('address');
            }
            if (! Schema::hasColumn('evacuation_posts', 'facilities_json')) {
                $table->json('facilities_json')->nullable()->after('source_note');
            }
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');

        Schema::table('evacuation_posts', function (Blueprint $table): void {
            $drops = [];
            foreach (['address', 'phone', 'facilities_json'] as $col) {
                if (Schema::hasColumn('evacuation_posts', $col)) {
                    $drops[] = $col;
                }
            }
            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });

        Schema::table('flood_reports', function (Blueprint $table): void {
            if (Schema::hasColumn('flood_reports', 'resolved_by')) {
                $table->dropConstrainedForeignId('resolved_by');
            }
            if (Schema::hasColumn('flood_reports', 'resolved_at')) {
                $table->dropColumn('resolved_at');
            }
        });
    }
};
