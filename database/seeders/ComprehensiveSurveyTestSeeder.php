<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\QuestionType;
use App\Models\ResponseAnswer;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ComprehensiveSurveyTestSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::value('id');
        $types = QuestionType::where('is_active', true)
            ->orderBy('category_order')
            ->orderBy('sort_order')
            ->get();

        if ($types->isEmpty()) {
            $this->command?->warn('Tabel question_types kosong. Jalankan QuestionTypeSeeder terlebih dahulu.');
            return;
        }

        Survey::withTrashed()->where('slug', 'uji-coba-28-sub-tipe-pertanyaan')->forceDelete();

        $survey = Survey::create([
            'title' => 'Survei Uji Coba Komprehensif 28 Sub-Tipe Pertanyaan',
            'slug' => 'uji-coba-28-sub-tipe-pertanyaan',
            'description' => 'Instrumen pengujian otomatis yang memuat 56 pertanyaan (28 sub-tipe x 2 variasi) dan 6 responden simulasi untuk menguji form builder, tampilan responden, statistik, cross-tab, dan ekspor.',
            'status' => 'published',
            'starts_at' => now()->subDays(7),
            'ends_at' => now()->addMonths(6),
            'allow_multiple_submissions' => true,
            'require_region' => false,
            'require_organization' => false,
            'created_by' => $creatorId,
        ]);

        $groups = [];
        $groupOrder = 1;
        foreach ($types->pluck('category_name', 'category_code')->unique() as $catCode => $catName) {
            $groups[$catCode] = QuestionGroup::create([
                'survey_id' => $survey->id,
                'title' => 'Bagian ' . $groupOrder . ' - ' . $catName,
                'description' => 'Kumpulan pertanyaan pengujian untuk kategori ' . $catName,
                'sort_order' => $groupOrder++,
            ]);
        }
        $createdQuestions = [];
        $qOrder = 1;

        foreach ($types as $qt) {
            $caps = $qt->builder_capabilities ?? [];

            for ($variant = 1; $variant <= 2; $variant++) {
                $code = 'P' . str_pad((string) $qOrder, 2, '0', STR_PAD_LEFT);

                $options = ! empty($caps['options']) ? [
                    ['value' => 'OPT1', 'label' => 'Sangat Baik / Sangat Setuju', 'score' => 4],
                    ['value' => 'OPT2', 'label' => 'Baik / Setuju', 'score' => 3],
                    ['value' => 'OPT3', 'label' => 'Cukup / Netral', 'score' => 2],
                    ['value' => 'OPT4', 'label' => 'Kurang / Tidak Setuju', 'score' => 1],
                ] : null;

                $matrixRows = ! empty($caps['matrix_rows']) ? [
                    ['code' => 'R1', 'label' => 'Kecepatan & Ketepatan Waktu Layanan'],
                    ['code' => 'R2', 'label' => 'Kejelasan Informasi & Prosedur'],
                    ['code' => 'R3', 'label' => 'Keramahan & Kompetensi Petugas'],
                ] : null;

                $matrixCols = ! empty($caps['matrix_columns']) ? [
                    ['value' => '1', 'label' => 'Kurang', 'score' => 1],
                    ['value' => '2', 'label' => 'Cukup', 'score' => 2],
                    ['value' => '3', 'label' => 'Baik', 'score' => 3],
                    ['value' => '4', 'label' => 'Sangat Baik', 'score' => 4],
                ] : null;

                $dualScale = ! empty($caps['dual_scale']);
                $matrixCols2 = $dualScale ? [
                    ['value' => '1', 'label' => 'Tidak Penting', 'score' => 1],
                    ['value' => '2', 'label' => 'Cukup Penting', 'score' => 2],
                    ['value' => '3', 'label' => 'Penting', 'score' => 3],
                    ['value' => '4', 'label' => 'Sangat Penting', 'score' => 4],
                ] : null;

                $hasMask = ! empty($caps['mask']);

                $createdQuestions[] = Question::create([
                    'survey_id' => $survey->id,
                    'question_group_id' => $groups[$qt->category_code]->id ?? null,
                    'question_type_id' => $qt->id,
                    'code' => $code,
                    'question_text' => "[{$qt->name} - Contoh {$variant}] Bagaimana penilaian/input Anda terkait aspek layanan ke-{$variant}?",
                    'help_text' => $qt->description,
                    'question_type' => $qt->code,
                    'options' => $options,
                    'matrix_rows' => $matrixRows,
                    'matrix_columns' => $matrixCols,
                    'scale_1_label' => $dualScale ? 'Tingkat Kinerja' : null,
                    'scale_2_label' => $dualScale ? 'Tingkat Kepentingan' : null,
                    'matrix_columns_secondary' => $matrixCols2,
                    'mask_pattern' => $hasMask ? '9999-9999-9999' : null,
                    'mask_placeholder' => $hasMask ? '0812-3456-7890' : null,
                    'weight' => 1.00,
                    'is_required' => false,
                    'sort_order' => $qOrder++,
                    'is_active' => true,
                ]);
            }
        }

        if (count($createdQuestions) >= 2) {
            $createdQuestions[1]->update([
                'condition_rules' => [$createdQuestions[0]->code => 'OPT1'],
            ]);
        }
        $regencies = DB::table('indonesia_cities')->inRandomOrder()->limit(6)->get(['code', 'province_code'])->all();
        $orgs = Organization::inRandomOrder()->limit(6)->pluck('id')->all();

        $respondents = [
            ['name' => 'Budi Santoso, S.Kom', 'email' => 'budi.santoso@dukcapil.go.id'],
            ['name' => 'Siti Aminah, S.AP', 'email' => 'siti.aminah@dukcapil.go.id'],
            ['name' => 'Ahmad Fauzi', 'email' => 'ahmad.fauzi@warga.id'],
            ['name' => 'Dewi Lestari, M.Si', 'email' => 'dewi.lestari@kemendagri.go.id'],
            ['name' => 'Rizky Pratama', 'email' => 'rizky.pratama@warga.id'],
            ['name' => 'Nurul Hidayah, S.Sos', 'email' => 'nurul.hidayah@dukcapil.go.id'],
        ];

        foreach ($respondents as $idx => $resp) {
            $loc = $regencies[$idx % max(count($regencies), 1)] ?? null;

            $response = SurveyResponse::create([
                'survey_id' => $survey->id,
                'organization_id' => $orgs[$idx % max(count($orgs), 1)] ?? null,
                'province_code' => $loc->province_code ?? '31',
                'regency_code' => $loc->code ?? '3175',
                'respondent_name' => $resp['name'],
                'respondent_email' => $resp['email'],
                'respondent_token' => (string) Str::uuid(),
                'ip_address' => '127.0.0.' . ($idx + 1),
                'user_agent' => 'Mozilla/5.0 (Seeder Test)',
                'is_test' => true,
                'submitted_at' => now()->subHours(6 - $idx),
            ]);

            $totalScore = 0;

            foreach ($createdQuestions as $q) {
                $caps = $q->typeDefinition?->builder_capabilities ?? [];
                $optIndex = ($idx + $q->sort_order) % 4;
                $optCode = 'OPT' . ($optIndex + 1);
                $scoreVal = 4 - $optIndex;
                $totalScore += $scoreVal;

                $answerText = null;
                $answerJson = null;

                if (! empty($caps['dual_scale'])) {
                    $answerJson = [
                        'R1' => ['scale_1' => (string) $scoreVal, 'scale_2' => (string) (($scoreVal % 4) + 1)],
                        'R2' => ['scale_1' => (string) (($scoreVal % 4) + 1), 'scale_2' => (string) $scoreVal],
                        'R3' => ['scale_1' => (string) $scoreVal, 'scale_2' => (string) $scoreVal],
                    ];
                } elseif (! empty($caps['matrix_rows'])) {
                    $answerJson = [
                        'R1' => (string) $scoreVal,
                        'R2' => (string) (($scoreVal % 4) + 1),
                        'R3' => (string) $scoreVal,
                    ];
                } elseif (! empty($caps['options'])) {
                    if (str_contains($q->question_type, 'multiple') || str_contains($q->question_type, 'ranking')) {
                        $answerJson = [$optCode, 'OPT' . ((($optIndex + 1) % 4) + 1)];
                    } else {
                        $answerText = $optCode;
                    }
                } elseif (str_contains($q->question_type, 'number') || str_contains($q->question_type, 'slider')) {
                    $answerText = (string) ($scoreVal * 25);
                } elseif (str_contains($q->question_type, 'date')) {
                    $answerText = now()->subDays($idx + 1)->format('Y-m-d');
                } elseif (! empty($caps['mask'])) {
                    $answerText = '0812-3456-789' . $idx;
                } else {
                    $answerText = "Jawaban uji coba {$resp['name']} untuk {$q->code}";
                }

                ResponseAnswer::create([
                    'survey_response_id' => $response->id,
                    'question_id' => $q->id,
                    'answer_text' => $answerText,
                    'answer_json' => $answerJson,
                    'score' => $scoreVal,
                ]);
            }

            $response->update(['total_score' => $totalScore]);
        }

        $this->command?->info('Berhasil membuat Survei Uji Coba dengan ' . count($createdQuestions) . ' pertanyaan (28 sub-tipe x 2) dan 6 responden!');
    }
}
