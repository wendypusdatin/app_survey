<?php

namespace Database\Seeders;

use App\Models\ReusableLabel;
use Illuminate\Database\Seeder;

class ReusableLabelSeeder extends Seeder
{
    public function run(): void
    {
        $labels = [
            [
                'name' => 'Skala Likert 5 Tingkat (Kepuasan)',
                'slug' => 'skala-likert-5-kepuasan',
                'source_type' => 'custom',
                'description' => 'Skala standar 1-5 untuk mengukur tingkat kepuasan atau persetujuan',
                'options' => [
                    ['value' => '1', 'label' => 'Sangat Tidak Puas / Sangat Tidak Setuju', 'score' => 1],
                    ['value' => '2', 'label' => 'Tidak Puas / Tidak Setuju', 'score' => 2],
                    ['value' => '3', 'label' => 'Netral / Cukup', 'score' => 3],
                    ['value' => '4', 'label' => 'Puas / Setuju', 'score' => 4],
                    ['value' => '5', 'label' => 'Sangat Puas / Sangat Setuju', 'score' => 5],
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Pilihan Biner (Ya / Tidak)',
                'slug' => 'pilihan-ya-tidak',
                'source_type' => 'custom',
                'description' => 'Pilihan standar Ya (skor 1) dan Tidak (skor 0) untuk ceklist dan asesmen',
                'options' => [
                    ['value' => '1', 'label' => 'Ya / Ada / Sesuai', 'score' => 1],
                    ['value' => '0', 'label' => 'Tidak / Belum Ada / Tidak Sesuai', 'score' => 0],
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Tingkat Kelayakan (Rendah - Sedang - Tinggi)',
                'slug' => 'tingkat-kelayakan-rst',
                'source_type' => 'custom',
                'description' => 'Skala penilaian kelayakan 3 tingkat',
                'options' => [
                    ['value' => '1', 'label' => 'Rendah', 'score' => 1],
                    ['value' => '2', 'label' => 'Sedang', 'score' => 2],
                    ['value' => '3', 'label' => 'Tinggi', 'score' => 3],
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Referensi Provinsi (Standar Dukcapil)',
                'slug' => 'ref-provinsi-dukcapil',
                'source_type' => 'region_province',
                'description' => 'Memuat seluruh daftar Provinsi dari tabel master Wilayah',
                'options' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Referensi Kabupaten / Kota (Standar Dukcapil)',
                'slug' => 'ref-kabkota-dukcapil',
                'source_type' => 'region_regency',
                'description' => 'Memuat daftar Kabupaten/Kota dari tabel master Wilayah',
                'options' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Referensi Kecamatan (Standar Dukcapil)',
                'slug' => 'ref-kecamatan-dukcapil',
                'source_type' => 'region_district',
                'description' => 'Memuat daftar Kecamatan dari tabel master Wilayah',
                'options' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Referensi Organisasi / Instansi',
                'slug' => 'ref-organisasi-instansi',
                'source_type' => 'organization',
                'description' => 'Memuat daftar Organisasi/Lembaga aktif dari tabel master Organisasi',
                'options' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Referensi Standar Asesmen / Kelayakan',
                'slug' => 'ref-standar-asesmen',
                'source_type' => 'assessment',
                'description' => 'Memuat daftar acuan Standar Asesmen aktif',
                'options' => null,
                'is_active' => true,
            ],
        ];

        foreach ($labels as $item) {
            ReusableLabel::updateOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }
    }
}
