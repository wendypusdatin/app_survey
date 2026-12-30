<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE questions DROP CONSTRAINT IF EXISTS questions_question_type_check');
        DB::statement('ALTER TABLE questions ALTER COLUMN question_type TYPE VARCHAR(60)');

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('question_type_id')->nullable()->after('reusable_label_id')->constrained('question_types')->nullOnDelete();
            $table->string('scale_1_label')->nullable()->after('matrix_columns');
            $table->string('scale_2_label')->nullable()->after('scale_1_label');
            $table->jsonb('matrix_columns_secondary')->nullable()->after('scale_2_label');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('question_type_id');
            $table->dropColumn(['scale_1_label', 'scale_2_label', 'matrix_columns_secondary']);
        });
    }
};
