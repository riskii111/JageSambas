<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('susceptibility_models', function (Blueprint $table) {
            $table->id();
            $table->string('version', 60)->unique();
            $table->string('algorithm');
            $table->timestamp('trained_at')->nullable();
            $table->text('dataset_info')->nullable();
            $table->json('input_variables_json')->nullable();
            $table->json('metrics_json');
            $table->json('feature_importance_json');
            $table->string('layer_file_path')->nullable();
            $table->string('status')->default('draft'); // draft | published | archived
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('description');
            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('susceptibility_models');
    }
};
