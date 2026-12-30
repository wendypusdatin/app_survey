<?php

namespace App\Http\Controllers;

use App\Exports\SurveyResponsesExport;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\Survey;
use App\Services\Analytics\AdvancedAnalyticsService;
use App\Services\Analytics\SurveyAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ReportExportController extends Controller
{
    public function printStatistics(Request $request, Survey $survey, SurveyAnalyticsService $analyticsService)
    {
        $includeTest = $request->boolean('include_test', true);
        $dateFrom = $request->input('date_from');
        $dateUntil = $request->input('date_until');

        $analyticsData = $analyticsService->getSurveyOverview($survey, [
            'include_test' => $includeTest,
            'date_from' => $dateFrom,
            'date_until' => $dateUntil,
        ]);

        return view('exports.print-statistics', [
            'survey' => $survey,
            'analyticsData' => $analyticsData,
            'includeTest' => $includeTest,
            'dateFrom' => $dateFrom,
            'dateUntil' => $dateUntil,
        ]);
    }

    public function printCrosstab(Request $request, Survey $survey, AdvancedAnalyticsService $advService)
    {
        $includeTest = $request->boolean('include_test', true);
        $dateFrom = $request->input('date_from');
        $dateUntil = $request->input('date_until');
        $rowQuestionId = $request->integer('row_question_id')
            ?: $request->integer('row_question')
            ?: $request->integer('row_id')
            ?: null;
        $colQuestionId = $request->integer('col_question_id')
            ?: $request->integer('col_question')
            ?: $request->integer('col_id')
            ?: null;

        if (! $rowQuestionId || ! $colQuestionId) {
            $defaultChoiceIds = Question::where('survey_id', $survey->id)
                ->where('is_active', true)
                ->whereNotIn('question_type', ['text_display', 'short_text', 'long_text', 'huge_text', 'file_upload'])
                ->orderBy('sort_order')
                ->limit(2)
                ->pluck('id')
                ->values();

            $rowQuestionId = $rowQuestionId ?: ($defaultChoiceIds[0] ?? null);
            $colQuestionId = $colQuestionId ?: ($defaultChoiceIds[1] ?? ($defaultChoiceIds[0] ?? null));
        }

        $filters = [
            'include_test' => $includeTest,
            'date_from' => $dateFrom,
            'date_until' => $dateUntil,
        ];

        $narrativeData = $advService->generateExecutiveNarrative($survey, $filters);

        $crossTabData = null;
        if ($rowQuestionId && $colQuestionId) {
            $crossTabData = $advService->buildCrossTab($survey, $rowQuestionId, $colQuestionId, $filters);
        }

        return view('exports.print-crosstab', [
            'survey' => $survey,
            'narrativeData' => $narrativeData,
            'crossTabData' => $crossTabData,
            'includeTest' => $includeTest,
        ]);
    }

    public function downloadHtml(Request $request, Survey $survey, SurveyAnalyticsService $analyticsService)
    {
        $includeTest = $request->boolean('include_test', true);
        $dateFrom = $request->input('date_from');
        $dateUntil = $request->input('date_until');

        $analyticsData = $analyticsService->getSurveyOverview($survey, [
            'include_test' => $includeTest,
            'date_from' => $dateFrom,
            'date_until' => $dateUntil,
        ]);

        $html = view('exports.print-statistics', [
            'survey' => $survey,
            'analyticsData' => $analyticsData,
            'includeTest' => $includeTest,
            'dateFrom' => $dateFrom,
            'dateUntil' => $dateUntil,
        ])->render();

        $html = str_replace('</head>', '<style>.top-bar{display:none!important;}</style></head>', $html);
        $filename = 'Laporan-Web-' . Str::slug($survey->title) . '-' . now()->format('Ymd') . '.html';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
    public function downloadExcel(Request $request, Survey $survey, SurveyAnalyticsService $analyticsService)
    {
        [$headers, $rows] = $this->buildTabularDataset($request, $survey, $analyticsService);
        $filename = 'Data-Mentah-' . Str::slug($survey->title) . '-' . now()->format('Ymd') . '.xlsx';

        return Excel::download(new SurveyResponsesExport($headers, $rows), $filename);
    }

    public function downloadCsv(Request $request, Survey $survey, SurveyAnalyticsService $analyticsService)
    {
        [$headers, $rows] = $this->buildTabularDataset($request, $survey, $analyticsService);
        $filename = 'Data-Mentah-' . Str::slug($survey->title) . '-' . now()->format('Ymd') . '.csv';

        return Excel::download(new SurveyResponsesExport($headers, $rows), $filename, \Maatwebsite\Excel\Excel::CSV);
    }

    public function downloadSpss(Request $request, Survey $survey, SurveyAnalyticsService $analyticsService)
    {
        $questions = Question::with(['reusableLabel', 'typeDefinition'])
            ->where('survey_id', $survey->id)
            ->where('is_active', true)
            ->where('question_type', '!=', 'text_display')
            ->orderBy('sort_order')
            ->get();

        $lines = [
            '* Syntax SPSS Otomatis - ' . $survey->title . '.',
            '* Dihasilkan pada ' . now()->format('d/m/Y H:i') . '.',
            'VARIABLE LABELS',
        ];

        $varLabels = [];
        $valLabels = [];

        foreach ($questions as $idx => $q) {
            $varName = 'Q' . ($idx + 1);
            $cleanText = str_replace(['"', "\r", "\n"], ["'", ' ', ' '], trim(strip_tags($q->question_text)));
            $varLabels[] = "  {$varName} \"{$cleanText}\"";

            $opts = $analyticsService->resolveQuestionOptions($q);
            if (count($opts) > 0) {
                $pairs = [];
                foreach ($opts as $oIdx => $opt) {
                    $cleanOpt = str_replace(['"', "\r", "\n"], ["'", ' ', ' '], (string) ($opt['label'] ?? ''));
                    $pairs[] = ($oIdx + 1) . " \"{$cleanOpt}\"";
                }
                $valLabels[] = "  {$varName} " . implode(' ', $pairs);
            }
        }

        if (count($varLabels) > 0) {
            $lines[] = implode("\n", $varLabels) . '.';
        }
        if (count($valLabels) > 0) {
            $lines[] = '';
            $lines[] = 'VALUE LABELS';
            $lines[] = implode(" /\n", $valLabels) . '.';
        }
        $lines[] = 'EXECUTE.';

        $filename = 'Syntax-SPSS-' . Str::slug($survey->title) . '-' . now()->format('Ymd') . '.sps';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    protected function buildTabularDataset(Request $request, Survey $survey, SurveyAnalyticsService $analyticsService): array
    {
        $filters = [
            'include_test' => $request->boolean('include_test', true),
            'date_from' => $request->input('date_from'),
            'date_until' => $request->input('date_until'),
        ];

        $questions = Question::with(['reusableLabel', 'typeDefinition'])
            ->where('survey_id', $survey->id)
            ->where('is_active', true)
            ->where('question_type', '!=', 'text_display')
            ->orderBy('sort_order')
            ->get();

        $optionMaps = [];
        $headers = ['No', 'ID Responden', 'Waktu Kirim', 'Status Uji Coba'];
        foreach ($questions as $idx => $q) {
            $headers[] = 'Q' . ($idx + 1) . ' - ' . trim(strip_tags($q->question_text));
            $map = [];
            foreach ($analyticsService->resolveQuestionOptions($q) as $opt) {
                $map[(string) $opt['value']] = $opt['label'];
            }
            $optionMaps[$q->id] = $map;
        }

        $responses = $analyticsService->buildFilteredResponseQuery($survey->id, $filters)
            ->orderBy('id')
            ->get();

        $answersByResponse = ResponseAnswer::whereIn('survey_response_id', $responses->pluck('id'))
            ->get()
            ->groupBy('survey_response_id');

        $rows = [];
        foreach ($responses as $rIdx => $resp) {
            $respAnswers = ($answersByResponse[$resp->id] ?? collect())->keyBy('question_id');
            $row = [
                $rIdx + 1,
                $resp->id,
                optional($resp->submitted_at ?? $resp->created_at)->format('Y-m-d H:i:s'),
                ! empty($resp->is_test) ? 'Uji Coba' : 'Resmi',
            ];

            foreach ($questions as $q) {
                $ans = $respAnswers->get($q->id);
                if (! $ans) {
                    $row[] = '';
                    continue;
                }

                $map = $optionMaps[$q->id] ?? [];
                $jsonData = $ans->answer_json;
                if (is_array($jsonData) && ! empty($jsonData)) {
                    $labels = [];
                    array_walk_recursive($jsonData, function ($val) use (&$labels, $map) {
                        if ($val !== null && $val !== '') {
                            $labels[] = $map[(string) $val] ?? (string) $val;
                        }
                    });
                    $row[] = implode('; ', $labels);
                } else {
                    $raw = (string) ($ans->answer_text ?? '');
                    $row[] = $map[$raw] ?? $raw;
                }
            }

            $rows[] = $row;
        }

        return [$headers, $rows];
    }
}
