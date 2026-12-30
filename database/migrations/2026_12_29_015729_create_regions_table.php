<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('Kode Kemendagri');
            $table->string('dukcapil_code', 20)->nullable()->index()->comment('Kode Standar Dukcapil');
            $table->string('parent_code', 20)->nullable()->index();
            $table->enum('level', ['province', 'regency', 'district'])->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
