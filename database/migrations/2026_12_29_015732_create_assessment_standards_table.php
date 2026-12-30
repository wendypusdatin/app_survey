<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_standards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('category')->nullable()->comment('Kategori Uji Kelayakan / Ceklist');
            $table->text('description')->nullable();
            $table->decimal('low_max_score', 8, 2)->default(40.00)->comment('Batas atas kategori Rendah');
            $table->decimal('medium_max_score', 8, 2)->default(75.00)->comment('Batas atas kategori Sedang (di atas ini = Tinggi)');
            $table->string('low_label')->default('Rendah');
            $table->string('medium_label')->default('Sedang');
            $table->string('high_label')->default('Tinggi');
            $table->jsonb('criteria_items')->nullable()->comment('Daftar indikator syarat/acuan dasar');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_standards');
    }
};
