<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_modules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('badge_color', 30)->default('info');
            $table->boolean('use_assessment_standard')->default(false)->comment('Aktifkan penilaian Rendah-Sedang-Tinggi');
            $table->boolean('use_period_label')->default(false)->comment('Aktifkan label periode berkala');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Isi modul awal otomatis
        DB::table('app_modules')->insert([
            [
                'code' => 'survey',
                'name' => 'Survei Umum',
                'badge_color' => 'info',
                'use_assessment_standard' => false,
                'use_period_label' => false,
                'description' => 'Modul pengumpulan data survei publik maupun tertutup',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'monev',
                'name' => 'Monitoring & Evaluasi (Monev)',
                'badge_color' => 'warning',
                'use_assessment_standard' => true,
                'use_period_label' => true,
                'description' => 'Modul pemantauan dan evaluasi program secara berkala',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'assessment',
                'name' => 'Asesmen / Ceklist Kelayakan',
                'badge_color' => 'success',
                'use_assessment_standard' => true,
                'use_period_label' => false,
                'description' => 'Modul uji kelayakan dan penilaian skor Rendah-Sedang-Tinggi',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('app_modules');
    }
};
