<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_response_id')->constrained('survey_responses')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->text('answer_text')->nullable()->comment('Untuk Single Choice, Text, dan Mask');
            $table->jsonb('answer_json')->nullable()->comment('Untuk Multiple Choice dan Array/Matriks');
            $table->decimal('score', 8, 2)->default(0);
            $table->timestamps();

            $table->index(['question_id', 'answer_text']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answers');
    }
};
