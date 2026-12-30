<?php

namespace App\Services\Export;

use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Services\Analytics\AdvancedAnalyticsService;
use App\Services\Analytics\SurveyAnalyticsService;
use Illuminate\Support\Str;
use ZipArchive;

class SurveyExportService
{
    public function buildTabularDataset(Survey $survey, bool $includeTest = false): array
    {
        $questions = $survey->questions()->where('is_active', true)->with('reusableLabel')->orderBy('sort_order')->get();
        $responses = SurveyResponse::with(['province', 'regency', 'district', 'organization', 'answers'])
            ->where('survey_id', $survey->id)
            ->when(!$includeTest, fn ($q) => $q->where('is_test', false))
            ->orderBy('submitted_at')
            ->get();

        $headers = [
            'ID_Respon',
            'Waktu_Kirim',
            'Nama_Responden',
            'Email',
            'Provinsi',
            'Kabupaten_Kota',
            'Kecamatan',
            'Organisasi',
            'Total_Skor',
            'Kategori_Kelayakan',
            'Status_Uji_Coba',
        ];

        foreach ($questions as $q) {
            $headers[] = $q->code . ' - ' . Str::limit($q->question_text, 40, '');
        }

        $rows = [];
        foreach ($responses as $resp) {
            $ansMap = $resp->answers->keyBy('question_id');
            $row = [
                $resp->id,
                $resp->submitted_at?->format('Y-m-d H:i:s'),
                $resp->respondent_name ?: 'Anonim',
                $resp->respondent_email ?: '-',
                $resp->province?->name ?: '-',
                $resp->regency?->name ?: '-',
                $resp->district?->name ?: '-',
                $resp->organization?->name ?: '-',
                (float) $resp->total_score,
                $resp->assessment_result ?: '-',
                $resp->is_test ? 'Uji Coba' : 'Valid',
            ];

            foreach ($questions as $q) {
                $ans = $ansMap->get($q->id);
                if (!$ans) {
                    $row[] = '';
                    continue;
                }

                if ($q->question_type === 'single_choice') {
                    $opts = collect($q->getEffectiveOptions())->keyBy(fn ($o) => (string) $o['value']);
                    $val = (string) $ans->answer_text;
                    $row[] = $opts->get($val)['label'] ?? $val;
                } elseif ($q->question_type === 'multiple_choice') {
                    $opts = collect($q->getEffectiveOptions())->keyBy(fn ($o) => (string) $o['value']);
                    $labels = collect((array) $ans->answer_json)
                        ->map(fn ($v) => $opts->get((string) $v)['label'] ?? $v)
                        ->implode('; ');
                    $row[] = $labels;
                } elseif ($q->question_type === 'array') {
                    $row[] = json_encode($ans->answer_json, JSON_UNESCAPED_UNICODE);
                } else {
                    $row[] = (string) $ans->answer_text;
                }
            }

            $rows[] = $row;
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    public function buildFullReportPayload(Survey $survey, bool $includeTest = false): array
    {
        $overview = app(SurveyAnalyticsService::class)->getSurveyOverview($survey, ['include_test' => $includeTest]);
        $advanced = app(AdvancedAnalyticsService::class);
        $questionStats = $advanced->getQuestionLevelStats($survey, $includeTest);
        $narrative = $advanced->generateAutomatedNarrative($survey, $questionStats, $includeTest);

        return [
            'survey' => $survey,
            'overview' => $overview,
            'question_stats' => $questionStats,
            'narrative' => $narrative,
            'generated_at' => now()->format('d M Y H:i'),
        ];
    }

    public function generateSpssPackageZip(Survey $survey, bool $includeTest = false): string
    {
        $questions = $survey->questions()->where('is_active', true)->with('reusableLabel')->orderBy('sort_order')->get();
        $responses = SurveyResponse::with(['answers'])
            ->where('survey_id', $survey->id)
            ->when(!$includeTest, fn ($q) => $q->where('is_test', false))
            ->orderBy('submitted_at')
            ->get();

        // 1. Susun CSV Numerik Mentah (SPSS-ready)
        $csvHeaders = ['RESP_ID', 'PROV_CODE', 'REG_CODE', 'ORG_ID', 'TOTAL_SCORE'];
        foreach ($questions as $q) {
            $varName = preg_replace('/[^a-zA-Z0-9_]/', '_', strtoupper($q->code));
            $csvHeaders[] = $varName;
        }

        $csvLines = [implode(',', $csvHeaders)];
        foreach ($responses as $resp) {
            $ansMap = $resp->answers->keyBy('question_id');
            $line = [
                $resp->id,
                $this->escapeCsv($resp->province_code ?? ''),
                $this->escapeCsv($resp->regency_code ?? ''),
                $resp->organization_id ?? '',
                (float) $resp->total_score,
            ];

            foreach ($questions as $q) {
                $ans = $ansMap->get($q->id);
                if (!$ans) {
                    $line[] = '';
                    continue;
                }
                if (!empty($ans->answer_json)) {
                    $line[] = $this->escapeCsv(json_encode($ans->answer_json));
                } else {
                    $line[] = $this->escapeCsv((string) $ans->answer_text);
                }
            }
            $csvLines[] = implode(',', $line);
        }

        // 2. Susun File Syntax SPSS (.sps) untuk Variable Labels & Value Labels
        $spsLines = [
            "* Syntax Kamus Data & Label SPSS untuk: {$survey->title}.",
            "* Dibuat otomatis oleh APP Survey Enterprise pada " . now()->format('Y-m-d H:i:s') . ".",
            "",
            "VARIABLE LABELS",
            "  RESP_ID 'ID Unik Responden'",
            "  PROV_CODE 'Kode Provinsi (Dukcapil)'",
            "  REG_CODE 'Kode Kabupaten/Kota (Dukcapil)'",
            "  ORG_ID 'ID Organisasi/Instansi'",
            "  TOTAL_SCORE 'Total Skor Evaluasi'",
        ];

        foreach ($questions as $q) {
            $varName = preg_replace('/[^a-zA-Z0-9_]/', '_', strtoupper($q->code));
            $cleanLabel = str_replace("'", "''", $q->question_text);
            $spsLines[] = "  {$varName} '{$cleanLabel}'";
        }
        $spsLines[] = ".";
        $spsLines[] = "";

        foreach ($questions as $q) {
            if (in_array($q->question_type, ['single_choice', 'multiple_choice'], true)) {
                $varName = preg_replace('/[^a-zA-Z0-9_]/', '_', strtoupper($q->code));
                $opts = $q->getEffectiveOptions();
                if (!empty($opts)) {
                    $spsLines[] = "VALUE LABELS {$varName}";
                    foreach ($opts as $opt) {
                        $v = str_replace("'", "''", (string) $opt['value']);
                        $l = str_replace("'", "''", (string) $opt['label']);
                        $spsLines[] = "  '{$v}' '{$l}'";
                    }
                    $spsLines[] = ".";
                }
            }
        }
        $spsLines[] = "EXECUTE.";

        // 3. Kemas ke dalam ZIP
        $tempDir = storage_path('app/temp-exports');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $zipPath = $tempDir . '/spss-package-' . $survey->short_code . '-' . time() . '.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('data_numerik_' . $survey->short_code . '.csv', implode("\n", $csvLines));
        $zip->addFromString('syntax_label_' . $survey->short_code . '.sps', implode("\n", $spsLines));
        $zip->close();

        return $zipPath;
    }

    protected function escapeCsv(string $value): string
    {
        $escaped = str_replace('"', '""', $value);
        return '"' . $escaped . '"';
    }
}

