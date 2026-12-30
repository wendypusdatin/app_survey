<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_types', function (Blueprint $table) {
            $table->id();
            $table->string('category_code', 50)->index();
            $table->string('category_name');
            $table->unsignedInteger('category_order')->default(1);
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->text('description')->comment('Penjelasan fungsi yang tampil di kotak kanan bawah');
            $table->string('preview_mode', 50)->comment('Mode render live preview di kotak kanan atas');
            $table->jsonb('preview_sample')->nullable()->comment('Data contoh dinamis untuk live preview');
            $table->jsonb('builder_capabilities')->nullable()->comment('Konfigurasi field apa saja yang aktif di builder');
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_types');
    }
};
