<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frontpage_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_title')->default('Portal Survei, Monev & Asesmen Terpadu');
            $table->string('site_subtitle')->default('Sistem Pengumpulan Data & Evaluasi Kinerja Berbasis Standar Nasional');
            $table->string('logo_path')->nullable();
            $table->string('hero_badge')->default('Resmi & Terverifikasi');
            $table->string('hero_title')->default('Suara & Data Anda Membangun Kualitas Layanan Lebih Baik');
            $table->text('hero_description')->nullable();
            $table->string('primary_color', 20)->default('#0f766e');
            $table->string('secondary_color', 20)->default('#0284c7');
            $table->boolean('show_statistics_counter')->default(true);
            $table->boolean('show_short_code_box')->default(true);
            $table->jsonb('info_cards')->nullable();
            $table->text('footer_text')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->timestamps();
        });

        DB::table('frontpage_settings')->insert([
            'site_title' => 'APP Survey Enterprise',
            'site_subtitle' => 'Portal Survei, Monitoring Evaluasi & Asesmen Kelayakan',
            'hero_badge' => 'Platform Data Terpadu',
            'hero_title' => 'Partisipasi Anda Menentukan Arah Perbaikan & Kebijakan',
            'hero_description' => 'Silakan pilih instrumen survei publik yang tersedia di bawah ini atau masukkan kode akses khusus (Short Code) untuk survei tertutup.',
            'primary_color' => '#0f766e',
            'secondary_color' => '#0369a1',
            'show_statistics_counter' => true,
            'show_short_code_box' => true,
            'info_cards' => json_encode([
                [
                    'title' => 'Keamanan Data Terjamin',
                    'description' => 'Seluruh isian responden dilindungi enkripsi dan standar keamanan informasi ketat.',
                ],
                [
                    'title' => 'Berbasis Standar Wilayah',
                    'description' => 'Terintegrasi dengan kode referensi wilayah nasional dan kelembagaan resmi.',
                ],
                [
                    'title' => 'Analisis Real-Time',
                    'description' => 'Data diolah secara otomatis menjadi indikator statistik dan evaluasi akurat.',
                ],
            ]),
            'footer_text' => '© 2026 APP Survey Enterprise. Seluruh Hak Cipta Dilindungi.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('frontpage_settings');
    }
};
