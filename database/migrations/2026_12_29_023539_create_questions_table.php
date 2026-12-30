<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->foreignId('question_group_id')->nullable()->constrained('question_groups')->nullOnDelete();
            $table->foreignId('reusable_label_id')->nullable()->constrained('reusable_labels')->nullOnDelete();
            $table->string('code', 50)->comment('Kode variabel unik, misal: Q01, P1_A (untuk SPSS & Cross-Tab)');
            $table->text('question_text');
            $table->text('help_text')->nullable();
            $table->enum('question_type', [
                'single_choice',
                'multiple_choice',
                'array',
                'text',
                'mask',
            ])->index();
            $table->jsonb('options')->nullable()->comment('Opsi pilihan manual jika tidak memakai reusable_label');
            $table->jsonb('matrix_rows')->nullable()->comment('Daftar sub-pertanyaan baris khusus tipe Array/Matriks');
            $table->jsonb('matrix_columns')->nullable()->comment('Daftar kolom skala khusus tipe Array/Matriks');
            $table->string('mask_pattern')->nullable()->comment('Pola input khusus tipe Mask, misal: 999999-999999-9999 (NIK) atau (021) 9999-9999');
            $table->string('mask_placeholder')->nullable();
            $table->decimal('weight', 8, 2)->default(1.00)->comment('Bobot pertanyaan untuk Asesmen/Monev');
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order')->default(1);
            $table->jsonb('condition_rules')->nullable()->comment('Aturan Skip Logic / Conditional Branching');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['survey_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
