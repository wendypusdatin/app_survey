<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('province_code', 20)->nullable()->index();
            $table->string('regency_code', 20)->nullable()->index();
            $table->string('district_code', 20)->nullable()->index();
            $table->string('respondent_name')->nullable();
            $table->string('respondent_email')->nullable();
            $table->string('respondent_token', 64)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->decimal('total_score', 10, 2)->default(0);
            $table->string('assessment_result')->nullable()->comment('Hasil evaluasi: Rendah, Sedang, atau Tinggi');
            $table->boolean('is_test')->default(false)->index()->comment('Penanda respons uji coba');
            $table->timestamp('submitted_at')->useCurrent()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_responses');
    }
};
