<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\ResponseAnswer;
use App\Models\ReusableLabel;
use App\Models\Survey;
use App\Models\SurveyGroup;
use App\Models\SurveyResponse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummySurveySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $likertLabel = ReusableLabel::where('slug', 'skala-likert-5-kepuasan')->first();

            // 1. Grup Survei Umum
            $group = SurveyGroup::updateOrCreate(
                ['slug' => 'grup-survei-layanan-publik-2026'],
                [
                    'name' => 'Survei Layanan & Informasi Publik 2026',
                    'module_type' => 'survey',
                    'description' => 'Kumpulan survei evaluasi kepuasan dan kebutuhan pengguna layanan digital.',
                    'is_active' => true,
                ]
            );

            // 2. Survei #1 (Lengkap 5 Kategori Pertanyaan + 5 Responden)
            $survey1 = Survey::updateOrCreate(
                ['slug' => 'survei-kepuasan-layanan-digital-publik-2026'],
                [
                    'survey_group_id' => $group->id,
                    'module_type' => 'survey',
                    'title' => 'Survei Kepuasan & Kebutuhan Layanan Digital Publik 2026',
                    'short_code' => 's-demo1',
                    'description' => 'Evaluasi menyeluruh terhadap kecepatan, kemudahan akses, stabilitas sistem, dan kualitas dukungan layanan digital.',
                    'welcome_message' => 'Terima kasih telah meluangkan waktu untuk mengisi survei evaluasi layanan digital kami.',
                    'closing_message' => 'Masukan Anda sangat berarti untuk peningkatan kualitas layanan publik ke depan.',
                    'visibility' => 'public',
                    'status' => 'published',
                    'require_region' => true,
                    'require_organization' => false,
                    'allow_multiple_submissions' => true,
                ]
            );

            // 3. Survei #2 (Survei Umum ke-2 untuk menguji Grid 2 Kolom di Halaman Depan)
            $survey2 = Survey::updateOrCreate(
                ['slug' => 'survei-evaluasi-portal-informasi-terbuka-2026'],
                [
                    'survey_group_id' => $group->id,
                    'module_type' => 'survey',
                    'title' => 'Survei Evaluasi Keterbukaan Portal Informasi Publik 2026',
                    'short_code' => 's-demo2',
                    'description' => 'Penilaian transparansi, kejelasan alur informasi, dan kemudahan pencarian dokumen publik pada portal resmi.',
                    'welcome_message' => 'Silakan berikan penilaian objektif Anda terhadap kelengkapan informasi pada portal ini.',
                    'closing_message' => 'Terima kasih atas partisipasi Anda dalam evaluasi keterbukaan informasi.',
                    'visibility' => 'public',
                    'status' => 'published',
                    'require_region' => true,
                    'require_organization' => false,
                    'allow_multiple_submissions' => true,
                ]
            );

            // Bersihkan data lama jika seeder dijalankan ulang
            $survey1->responses()->forceDelete();
            $survey1->questions()->forceDelete();
            $survey1->questionGroups()->delete();

            $survey2->questions()->forceDelete();

            // Buat 1 pertanyaan contoh di Survei #2
            Question::create([
                'survey_id' => $survey2->id,
                'reusable_label_id' => $likertLabel?->id,
                'code' => 'INF01',
                'question_text' => 'Bagaimana penilaian Anda terhadap kemudahan menemukan informasi publik di portal ini?',
                'question_type' => 'single_choice',
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 1,
            ]);

            // Grup Pertanyaan untuk Survei #1
            $qg1 = QuestionGroup::create([
                'survey_id' => $survey1->id,
                'title' => 'Bagian A: Profil Penggunaan & Kepuasan Umum',
                'sort_order' => 1,
            ]);

            $qg2 = QuestionGroup::create([
                'survey_id' => $survey1->id,
                'title' => 'Bagian B: Penilaian Matriks & Masukan Terbuka',
                'sort_order' => 2,
            ]);

            // === KATEGORI 1: SINGLE CHOICE (3 Soal) ===
            $q1 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg1->id,
                'reusable_label_id' => $likertLabel?->id,
                'code' => 'Q01',
                'question_text' => 'Seberapa puas Anda terhadap kualitas layanan digital secara keseluruhan?',
                'question_type' => 'single_choice',
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 1,
            ]);

            $q2 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg1->id,
                'code' => 'Q02',
                'question_text' => 'Seberapa sering Anda mengakses layanan portal digital ini dalam satu bulan terakhir?',
                'question_type' => 'single_choice',
                'options' => [
                    ['value' => '1', 'label' => 'Baru Pertama Kali', 'score' => 1],
                    ['value' => '2', 'label' => '1 - 3 Kali Sebulan', 'score' => 2],
                    ['value' => '3', 'label' => 'Setiap Minggu', 'score' => 3],
                    ['value' => '4', 'label' => 'Hampir Setiap Hari', 'score' => 4],
                ],
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 2,
            ]);

            $q3 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg1->id,
                'code' => 'Q03',
                'question_text' => 'Perangkat utama apa yang paling sering Anda gunakan saat mengakses layanan?',
                'question_type' => 'single_choice',
                'options' => [
                    ['value' => '1', 'label' => 'Smartphone (Android / iOS)', 'score' => 3],
                    ['value' => '2', 'label' => 'Laptop / Komputer Desktop', 'score' => 3],
                    ['value' => '3', 'label' => 'Tablet / iPad', 'score' => 2],
                ],
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 3,
            ]);

            // === KATEGORI 2: MULTIPLE CHOICE (2 Soal) ===
            $q4 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg1->id,
                'code' => 'Q04',
                'question_text' => 'Fitur layanan apa saja yang pernah Anda gunakan? (Boleh pilih lebih dari satu)',
                'question_type' => 'multiple_choice',
                'options' => [
                    ['value' => 'F1', 'label' => 'Pengajuan Permohonan Online', 'score' => 2],
                    ['value' => 'F2', 'label' => 'Pelacakan Status Berkas', 'score' => 2],
                    ['value' => 'F3', 'label' => 'Unduh Dokumen / Sertifikat', 'score' => 2],
                    ['value' => 'F4', 'label' => 'Layanan Pengaduan & Konsultasi', 'score' => 2],
                ],
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 4,
            ]);

            $q5 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg1->id,
                'code' => 'Q05',
                'question_text' => 'Kendala teknis apa yang pernah Anda temui saat menggunakan sistem?',
                'question_type' => 'multiple_choice',
                'options' => [
                    ['value' => 'K1', 'label' => 'Tidak Ada Kendala (Lancar)', 'score' => 4],
                    ['value' => 'K2', 'label' => 'Waktu Muat Halaman Agak Lambat', 'score' => 2],
                    ['value' => 'K3', 'label' => 'Tampilan Kurang Jelas di Layar HP', 'score' => 2],
                    ['value' => 'K4', 'label' => 'Notifikasi Email/WA Terlambat Masuk', 'score' => 1],
                ],
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 5,
            ]);
            // === KATEGORI 3: ARRAY / MATRIKS GRID (2 Soal) ===
            $q6 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg2->id,
                'code' => 'Q06',
                'question_text' => 'Berikan penilaian Anda terhadap kinerja teknis sistem pada aspek berikut:',
                'question_type' => 'array',
                'matrix_rows' => [
                    ['code' => 'R1', 'label' => 'Kecepatan Akses & Respon Server'],
                    ['code' => 'R2', 'label' => 'Kestabilan Sistem Tanpa Error'],
                    ['code' => 'R3', 'label' => 'Keamanan & Kerahasiaan Data Pengguna'],
                ],
                'matrix_columns' => [
                    ['value' => '1', 'label' => 'Kurang', 'score' => 1],
                    ['value' => '2', 'label' => 'Cukup', 'score' => 2],
                    ['value' => '3', 'label' => 'Baik', 'score' => 3],
                    ['value' => '4', 'label' => 'Sangat Baik', 'score' => 4],
                ],
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 6,
            ]);

            $q7 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg2->id,
                'code' => 'Q07',
                'question_text' => 'Berikan penilaian Anda terhadap kualitas dukungan petugas layanan pada aspek berikut:',
                'question_type' => 'array',
                'matrix_rows' => [
                    ['code' => 'R1', 'label' => 'Kecepatan Respon Bantuan (Helpdesk)'],
                    ['code' => 'R2', 'label' => 'Kejelasan Solusi yang Diberikan'],
                ],
                'matrix_columns' => [
                    ['value' => '1', 'label' => 'Kurang', 'score' => 1],
                    ['value' => '2', 'label' => 'Cukup', 'score' => 2],
                    ['value' => '3', 'label' => 'Baik', 'score' => 3],
                    ['value' => '4', 'label' => 'Sangat Baik', 'score' => 4],
                ],
                'weight' => 1,
                'is_required' => true,
                'sort_order' => 7,
            ]);

            // === KATEGORI 4: TEXT QUESTIONS (2 Soal) ===
            $q8 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg2->id,
                'code' => 'Q08',
                'question_text' => 'Apa saran utama Anda untuk meningkatkan kecepatan dan kemudahan layanan digital ini?',
                'question_type' => 'text',
                'weight' => 0,
                'is_required' => true,
                'sort_order' => 8,
            ]);

            $q9 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg2->id,
                'code' => 'Q09',
                'question_text' => 'Fitur baru apa yang paling Anda harapkan tersedia pada pembaruan aplikasi berikutnya?',
                'question_type' => 'text',
                'weight' => 0,
                'is_required' => false,
                'sort_order' => 9,
            ]);

            // === KATEGORI 5: MASK QUESTIONS / TERSTRUKTUR (2 Soal) ===
            $q10 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg2->id,
                'code' => 'Q10',
                'question_text' => 'Nomor Telepon / WhatsApp Konfirmasi (Format Terstruktur)',
                'question_type' => 'mask',
                'mask_pattern' => '9999-9999-9999',
                'mask_placeholder' => '0812-3456-7890',
                'weight' => 0,
                'is_required' => true,
                'sort_order' => 10,
            ]);

            $q11 = Question::create([
                'survey_id' => $survey1->id,
                'question_group_id' => $qg2->id,
                'code' => 'Q11',
                'question_text' => 'Kode Pos Domisili Responden (5 Digit)',
                'question_type' => 'mask',
                'mask_pattern' => '99999',
                'mask_placeholder' => '13510',
                'weight' => 0,
                'is_required' => true,
                'sort_order' => 11,
            ]);
            // 4. Data 5 Responden Valid dengan variasi wilayah, skor, & kata kunci teks
            $respondents = [
                [
                    'name' => 'Andi Pratama',
                    'email' => 'andi.pratama@example.com',
                    'province' => '31',
                    'regency' => '3175',
                    'days_ago' => 4,
                    'q1' => '5', 'q2' => '4', 'q3' => '1',
                    'q4' => ['F1', 'F2', 'F3'],
                    'q5' => ['K1'],
                    'q6' => ['R1' => '4', 'R2' => '4', 'R3' => '4'],
                    'q7' => ['R1' => '4', 'R2' => '4'],
                    'q8' => 'Kecepatan akses aplikasi sudah sangat stabil dan tampilan sangat mudah dipahami pengguna baru.',
                    'q9' => 'Integrasi notifikasi WhatsApp otomatis saat dokumen selesai diproses.',
                    'q10' => '0812-8890-1122',
                    'q11' => '13510',
                    'total_score' => 38.00,
                ],
                [
                    'name' => 'Siti Rahmawati',
                    'email' => 'siti.rahma@example.com',
                    'province' => '32',
                    'regency' => '3273',
                    'days_ago' => 3,
                    'q1' => '4', 'q2' => '3', 'q3' => '2',
                    'q4' => ['F1', 'F3'],
                    'q5' => ['K2'],
                    'q6' => ['R1' => '3', 'R2' => '4', 'R3' => '4'],
                    'q7' => ['R1' => '3', 'R2' => '4'],
                    'q8' => 'Tingkatkan kecepatan muat halaman saat jam sibuk dan pertahankan tampilan bersih.',
                    'q9' => 'Fitur unduh rekap laporan bulanan dalam format Excel dan PDF.',
                    'q10' => '0813-2244-5566',
                    'q11' => '40115',
                    'total_score' => 33.00,
                ],
                [
                    'name' => 'Budi Santoso',
                    'email' => 'budi.santoso@example.com',
                    'province' => '33',
                    'regency' => '3374',
                    'days_ago' => 2,
                    'q1' => '5', 'q2' => '4', 'q3' => '1',
                    'q4' => ['F1', 'F2', 'F3', 'F4'],
                    'q5' => ['K1'],
                    'q6' => ['R1' => '4', 'R2' => '4', 'R3' => '4'],
                    'q7' => ['R1' => '4', 'R2' => '3'],
                    'q8' => 'Sistem sangat stabil dan responsif, pertahankan kecepatan layanan digital seperti sekarang.',
                    'q9' => 'Aplikasi mobile khusus Android agar pelacakan status lebih praktis.',
                    'q10' => '0857-4100-9876',
                    'q11' => '50132',
                    'total_score' => 39.00,
                ],
                [
                    'name' => 'Dewi Lestari',
                    'email' => 'dewi.lestari@example.com',
                    'province' => '35',
                    'regency' => '3578',
                    'days_ago' => 1,
                    'q1' => '3', 'q2' => '2', 'q3' => '1',
                    'q4' => ['F1', 'F4'],
                    'q5' => ['K2', 'K3'],
                    'q6' => ['R1' => '2', 'R2' => '3', 'R3' => '3'],
                    'q7' => ['R1' => '3', 'R2' => '3'],
                    'q8' => 'Perbaiki tampilan menu di layar smartphone dan percepat notifikasi email konfirmasi.',
                    'q9' => 'Panduan video singkat pengisian formulir di halaman depan aplikasi.',
                    'q10' => '0811-3099-4411',
                    'q11' => '60119',
                    'total_score' => 26.00,
                ],
                [
                    'name' => 'Rizky Hidayat',
                    'email' => 'rizky.hidayat@example.com',
                    'province' => '36',
                    'regency' => '3671',
                    'days_ago' => 0,
                    'q1' => '4', 'q2' => '3', 'q3' => '2',
                    'q4' => ['F2', 'F3'],
                    'q5' => ['K1'],
                    'q6' => ['R1' => '4', 'R2' => '3', 'R3' => '4'],
                    'q7' => ['R1' => '4', 'R2' => '4'],
                    'q8' => 'Layanan sudah stabil, kecepatan pencarian data cukup baik, namun tampilan form bisa lebih ringkas.',
                    'q9' => 'Notifikasi status permohonan langsung terhubung ke email dan WhatsApp.',
                    'q10' => '0878-7766-3322',
                    'q11' => '15111',
                    'total_score' => 34.00,
                ],
            ];

            foreach ($respondents as $r) {
                $resp = SurveyResponse::create([
                    'survey_id' => $survey1->id,
                    'province_code' => $r['province'],
                    'regency_code' => $r['regency'],
                    'respondent_name' => $r['name'],
                    'respondent_email' => $r['email'],
                    'ip_address' => '127.0.0.1',
                    'total_score' => $r['total_score'],
                    'is_test' => false,
                    'submitted_at' => now()->subDays($r['days_ago']),
                ]);

                $answersPayload = [
                    [$q1->id, $r['q1'], null, (float) $r['q1']],
                    [$q2->id, $r['q2'], null, (float) $r['q2']],
                    [$q3->id, $r['q3'], null, 3.0],
                    [$q4->id, null, $r['q4'], count($r['q4']) * 2.0],
                    [$q5->id, null, $r['q5'], 2.0],
                    [$q6->id, null, $r['q6'], array_sum(array_map('floatval', $r['q6']))],
                    [$q7->id, null, $r['q7'], array_sum(array_map('floatval', $r['q7']))],
                    [$q8->id, $r['q8'], null, 0.0],
                    [$q9->id, $r['q9'], null, 0.0],
                    [$q10->id, $r['q10'], null, 0.0],
                    [$q11->id, $r['q11'], null, 0.0],
                ];

                foreach ($answersPayload as [$qId, $aText, $aJson, $score]) {
                    ResponseAnswer::create([
                        'survey_response_id' => $resp->id,
                        'question_id' => $qId,
                        'answer_text' => $aText,
                        'answer_json' => $aJson,
                        'score' => $score,
                    ]);
                }
            }
        });
    }
}
