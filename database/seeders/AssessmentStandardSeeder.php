<?php

namespace Database\Seeders;

use App\Models\AssessmentStandard;
use Illuminate\Database\Seeder;

class AssessmentStandardSeeder extends Seeder
{
    public function run(): void
    {
        $standards = [
            [
                'code' => 'IKM-4',
                'name' => 'Indeks Kepuasan Masyarakat (Skala 1 - 4)',
                'category' => 'Pelayanan Publik',
                'description' => 'Standar penilaian kepuasan layanan publik berbasis bobot nilai 1 sampai 4.',
                'low_max_score' => 2.50,
                'medium_max_score' => 3.25,
                'low_label' => 'Kurang Baik',
                'medium_label' => 'Baik',
                'high_label' => 'Sangat Baik',
                'is_active' => true,
            ],
            [
                'code' => 'LIKERT-5',
                'name' => 'Evaluasi Skala Likert (Skala 1 - 5)',
                'category' => 'Evaluasi & Kinerja',
                'description' => 'Standar penilaian persepsi atau kinerja berbasis skala 1 sampai 5.',
                'low_max_score' => 2.50,
                'medium_max_score' => 3.75,
                'low_label' => 'Rendah / Perlu Perbaikan',
                'medium_label' => 'Sedang / Cukup',
                'high_label' => 'Tinggi / Sangat Baik',
                'is_active' => true,
            ],
            [
                'code' => 'QUIZ-100',
                'name' => 'Penilaian Tes / Kuis (Skala 0 - 100)',
                'category' => 'Ujian & Kompetensi',
                'description' => 'Standar kelulusan tes atau kuis dengan rentang nilai total 0 sampai 100.',
                'low_max_score' => 60.00,
                'medium_max_score' => 80.00,
                'low_label' => 'Belum Lulus',
                'medium_label' => 'Lulus / Cukup',
                'high_label' => 'Lulus Memuaskan',
                'is_active' => true,
            ],
        ];

        foreach ($standards as $item) {
            AssessmentStandard::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
