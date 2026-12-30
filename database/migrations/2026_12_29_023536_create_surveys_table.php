<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_group_id')->nullable()->constrained('survey_groups')->nullOnDelete();
            $table->foreignId('assessment_standard_id')->nullable()->constrained('assessment_standards')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('module_type', ['survey', 'monev', 'assessment', 'other'])->default('survey')->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('short_code', 16)->unique()->comment('Kode untuk Short URL akses cepat/private');
            $table->text('description')->nullable();
            $table->text('welcome_message')->nullable();
            $table->text('closing_message')->nullable();
            $table->enum('visibility', ['public', 'private'])->default('public')->index();
            $table->enum('status', ['draft', 'published', 'closed'])->default('draft')->index();
            $table->string('period_label')->nullable()->comment('Misal: Triwulan I 2026 (untuk Monev)');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_responses')->nullable();
            $table->boolean('allow_multiple_submissions')->default(false);
            $table->boolean('require_region')->default(false);
            $table->boolean('require_organization')->default(false);
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
