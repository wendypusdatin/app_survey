<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reusable_labels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nama Grup Label, misal: Skala Likert 5 Tingkat');
            $table->string('slug')->unique();
            $table->string('source_type')->default('custom')->comment('custom, region_province, region_regency, region_district, organization, assessment');
            $table->text('description')->nullable();
            $table->jsonb('options')->nullable()->comment('Array pasangan label, value, dan bobot skor');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reusable_labels');
    }
};
