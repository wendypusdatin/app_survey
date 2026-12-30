<?php

namespace App\Services\Analytics;

use App\Models\AppModule;
use App\Models\Organization;
use App\Models\Question;
use App\Models\Region;
use App\Models\ResponseAnswer;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Support\Collection;

class SurveyAnalyticsService
{
    public function buildFilteredResponseQuery(int $surveyId, array $filters = [])
    {
        return SurveyResponse::where('survey_id', $surveyId)
            ->when(empty($filters['include_test']), fn ($q) => $q->where('is_test', false))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('submitted_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_until']), fn ($q) => $q->whereDate('submitted_at', '<=', $filters['date_until']));
    }

    public function hasScoring(Survey $survey): bool
    {
        return (bool) AppModule::where('code', $survey->module_type)->value('use_assessment_standard')
            || ! empty($survey->assessment_standard_id);
    }

    public function resolveQuestionOptions(Question $question): array
    {
        $opts = $question->getEffectiveOptions();
        if (! empty($opts)) {
            return $opts;
        }
        $tCode = (string) $question->question_type;
        if (str_contains($tCode, '5point')) {
            return collect(range(1, 5))->map(fn ($n) => ['value' => (string) $n, 'label' => "Skala {$n}"])->all();
        }
        if (str_contains($tCode, '10point')) {
            return collect(range(1, 10))->map(fn ($n) => ['value' => (string) $n, 'label' => "Skala {$n}"])->all();
        }
        if (str_contains($tCode, 'yes_no')) {
            return [['value' => 'Y', 'label' => 'Ya'], ['value' => 'N', 'label' => 'Tidak']];
        }
        if (str_contains($tCode, 'gender')) {
            return [['value' => 'M', 'label' => 'Laki-laki'], ['value' => 'F', 'label' => 'Perempuan']];
        }
        return [];
    }

    public function getSurveyOverview(Survey $survey, array $filters = []): array
    {
        $baseQuery = $this->buildFilteredResponseQuery($survey->id, $filters);
        $totalResponses = (clone $baseQuery)->count();
        $hasScoring = $this->hasScoring($survey);
        $avgScore = $hasScoring ? round((float) ((clone $baseQuery)->avg('total_score') ?? 0), 2) : null;

        $dailyTrend = (clone $baseQuery)
            ->selectRaw('DATE(submitted_at) as submit_date, COUNT(*) as total')
            ->groupBy('submit_date')
            ->orderBy('submit_date')
            ->get();

        $responseIds = (clone $baseQuery)->pluck('id');
        $questions = $survey->questions()
            ->where('is_active', true)
            ->with(['reusableLabel', 'typeDefinition'])
            ->orderBy('sort_order')
            ->get();

        $questionCharts = [];
        foreach ($questions as $index => $question) {
            $questionCharts[] = $this->analyzeQuestion($question, $index + 1, $responseIds, $totalResponses, $hasScoring);
        }

        return [
            'has_scoring' => $hasScoring,
            'total_responses' => $totalResponses,
            'average_score' => $avgScore,
            'daily_trend' => [
                'labels' => $dailyTrend->pluck('submit_date')->toArray(),
                'values' => $dailyTrend->pluck('total')->toArray(),
            ],
            'questions' => $questionCharts,
        ];
    }
    public function analyzeQuestion(Question $question, int $number, Collection $responseIds, int $totalResponses, bool $hasScoring = false): array
    {
        $tCode = (string) $question->question_type;
        $typeName = $question->typeDefinition?->name ?? $tCode;
        $caps = $question->typeDefinition?->builder_capabilities ?? [];
        $catCode = $question->typeDefinition?->category_code ?? '';

        if ($tCode === 'text_display' || $catCode === 'display') {
            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'display', 'default_chart' => 'bar',
                'answered_count' => 0, 'avg_score' => null, 'labels' => [], 'values' => [],
                'percentages' => [], 'matrix' => [], 'sub_items' => [], 'numeric_summary' => null, 'sample_texts' => [],
            ];
        }

        $answers = ResponseAnswer::where('question_id', $question->id)
            ->whereIn('survey_response_id', $responseIds)
            ->get();

        $answeredCount = $answers->count();
        $avgScore = $hasScoring ? round((float) ($answers->avg('score') ?? 0), 2) : null;

        if (! empty($caps['dual_scale'])) {
            $rows = $question->matrix_rows ?? [];
            $cols1 = $question->matrix_columns ?? [];
            $cols2 = $question->matrix_columns_secondary ?? [];
            $datasets = [];

            foreach ($cols1 as $c1) {
                $v1 = (string) $c1['value'];
                $counts = array_map(fn ($r) => $answers->filter(fn ($a) => (string) (((array) $a->answer_json)[$r['code']]['scale_1'] ?? '') === $v1)->count(), $rows);
                $datasets[] = ['label' => ($question->scale_1_label ?: 'Skala 1') . ': ' . $c1['label'], 'data' => $counts];
            }
            foreach ($cols2 as $c2) {
                $v2 = (string) $c2['value'];
                $counts = array_map(fn ($r) => $answers->filter(fn ($a) => (string) (((array) $a->answer_json)[$r['code']]['scale_2'] ?? '') === $v2)->count(), $rows);
                $datasets[] = ['label' => ($question->scale_2_label ?: 'Skala 2') . ': ' . $c2['label'], 'data' => $counts];
            }

            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'matrix', 'default_chart' => 'bar',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore, 'labels' => array_column($rows, 'label'),
                'values' => [], 'percentages' => [], 'matrix' => $datasets, 'sub_items' => [], 'numeric_summary' => null, 'sample_texts' => [],
            ];
        }

        if (! empty($caps['matrix_rows']) && ! empty($question->matrix_columns)) {
            $rows = $question->matrix_rows ?? [];
            $cols = $question->matrix_columns ?? [];
            $datasets = [];

            foreach ($cols as $col) {
                $colVal = (string) $col['value'];
                $rowCounts = array_map(function ($row) use ($answers, $colVal) {
                    $rCode = (string) $row['code'];
                    return $answers->filter(function ($ans) use ($rCode, $colVal) {
                        $arr = (array) $ans->answer_json;
                        if (! isset($arr[$rCode])) {
                            return false;
                        }
                        return is_array($arr[$rCode]) ? in_array($colVal, array_map('strval', $arr[$rCode]), true) : (string) $arr[$rCode] === $colVal;
                    })->count();
                }, $rows);
                $datasets[] = ['label' => $col['label'], 'data' => $rowCounts];
            }

            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'matrix', 'default_chart' => 'bar',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore, 'labels' => array_column($rows, 'label'),
                'values' => [], 'percentages' => [], 'matrix' => $datasets, 'sub_items' => [], 'numeric_summary' => null, 'sample_texts' => [],
            ];
        }

        if (! empty($caps['matrix_rows']) && (str_contains($tCode, 'num') || $catCode === 'numeric')) {
            $rows = $question->matrix_rows ?? [];
            $subItems = [];
            $labels = [];
            $means = [];

            foreach ($rows as $r) {
                $rCode = (string) $r['code'];
                $vals = $answers->map(fn ($a) => ((array) $a->answer_json)[$rCode] ?? null)->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v)->values();
                $mean = $vals->isNotEmpty() ? round($vals->avg(), 2) : 0;
                $labels[] = $r['label'];
                $means[] = $mean;
                $subItems[] = [
                    'label' => $r['label'],
                    'min' => $vals->isNotEmpty() ? round($vals->min(), 2) : 0,
                    'mean' => $mean,
                    'max' => $vals->isNotEmpty() ? round($vals->max(), 2) : 0,
                ];
            }

            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'multi_numeric', 'default_chart' => 'bar',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore, 'labels' => $labels,
                'values' => $means, 'percentages' => [], 'matrix' => [], 'sub_items' => $subItems, 'numeric_summary' => null, 'sample_texts' => [],
            ];
        }
        if (! empty($caps['matrix_rows'])) {
            $rows = $question->matrix_rows ?? [];
            $subItems = [];
            foreach ($rows as $r) {
                $rCode = (string) $r['code'];
                $texts = $answers->map(fn ($a) => ((array) $a->answer_json)[$rCode] ?? null)->filter()->take(5)->values()->all();
                $subItems[] = ['label' => $r['label'], 'samples' => $texts];
            }

            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'multi_text', 'default_chart' => 'bar',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore, 'labels' => [],
                'values' => [], 'percentages' => [], 'matrix' => [], 'sub_items' => $subItems, 'numeric_summary' => null, 'sample_texts' => [],
            ];
        }

        $resolvedOpts = $this->resolveQuestionOptions($question);
        $isMulti = $catCode === 'multiple_choice' || str_contains($tCode, 'multiple') || str_contains($tCode, 'ranking');
        $isChoice = ! empty($resolvedOpts) || ! empty($caps['options']) || in_array($catCode, ['single_choice', 'multiple_choice'], true) || str_contains($tCode, 'organization') || str_contains($tCode, 'region');

        if ($isChoice) {
            $counts = [];
            if (str_contains($tCode, 'organization')) {
                foreach ($answers as $ans) {
                    $orgName = is_numeric($ans->answer_text)
                        ? (Organization::where('id', $ans->answer_text)->value('name') ?? (string) $ans->answer_text)
                        : (string) $ans->answer_text;
                    if ($orgName !== '') {
                        $counts[$orgName] = ['label' => $orgName, 'count' => ($counts[$orgName]['count'] ?? 0) + 1];
                    }
                }
            } elseif (str_contains($tCode, 'region')) {
                foreach ($answers as $ans) {
                    $json = (array) $ans->answer_json;
                    $provName = ! empty($json['province'])
                        ? (Region::where('code', $json['province'])->value('name') ?? $json['province'])
                        : (string) $ans->answer_text;
                    if ($provName !== '') {
                        $counts[$provName] = ['label' => $provName, 'count' => ($counts[$provName]['count'] ?? 0) + 1];
                    }
                }
            } else {
                foreach ($resolvedOpts as $opt) {
                    $counts[(string) $opt['value']] = ['label' => $opt['label'], 'count' => 0];
                }
                foreach ($answers as $ans) {
                    $vals = $isMulti ? (array) $ans->answer_json : [(string) $ans->answer_text];
                    foreach ($vals as $val) {
                        $k = (string) $val;
                        if ($k === '') {
                            continue;
                        }
                        if (! isset($counts[$k])) {
                            $counts[$k] = ['label' => $k, 'count' => 0];
                        }
                        $counts[$k]['count']++;
                    }
                }
            }

            $labels = array_column($counts, 'label');
            $values = array_column($counts, 'count');
            $percentages = array_map(fn ($c) => $answeredCount > 0 ? round(($c / $answeredCount) * 100, 1) : 0, $values);

            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'choice', 'default_chart' => $isMulti ? 'bar' : 'doughnut',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore, 'labels' => $labels,
                'values' => $values, 'percentages' => $percentages, 'matrix' => [], 'sub_items' => [], 'numeric_summary' => null, 'sample_texts' => [],
            ];
        }

        if (str_contains($tCode, 'number') || str_contains($tCode, 'numeric') || str_contains($tCode, 'slider')) {
            $nums = $answers->pluck('answer_text')->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v)->sort()->values();
            $summary = [
                'min' => $nums->isNotEmpty() ? round($nums->min(), 2) : 0,
                'mean' => $nums->isNotEmpty() ? round($nums->avg(), 2) : 0,
                'median' => $nums->isNotEmpty() ? round($nums->median(), 2) : 0,
                'max' => $nums->isNotEmpty() ? round($nums->max(), 2) : 0,
            ];

            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'numeric', 'default_chart' => 'bar',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore,
                'labels' => ['Minimum', 'Rata-Rata', 'Median', 'Maksimum'],
                'values' => [$summary['min'], $summary['mean'], $summary['median'], $summary['max']],
                'percentages' => [], 'matrix' => [], 'sub_items' => [], 'numeric_summary' => $summary, 'sample_texts' => [],
            ];
        }

        if (str_contains($tCode, 'mask') || str_contains($tCode, 'date') || str_contains($tCode, 'file')) {
            $items = $answers->map(fn ($a) => $a->answer_text ?: ($a->file_path ? basename($a->file_path) : ''))->filter()->take(8)->values()->all();
            return [
                'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
                'type_name' => $typeName, 'mode' => 'list', 'default_chart' => 'bar',
                'answered_count' => $answeredCount, 'avg_score' => $avgScore, 'labels' => [],
                'values' => [], 'percentages' => [], 'matrix' => [], 'sub_items' => [], 'numeric_summary' => null, 'sample_texts' => $items,
            ];
        }

        $texts = $answers->pluck('answer_text')->filter()->values();
        $keywords = $this->extractTopKeywords($texts->all(), 8);

        return [
            'id' => $question->id, 'number' => $number, 'text' => $question->question_text,
            'type_name' => $typeName, 'mode' => 'text', 'default_chart' => 'bar',
            'answered_count' => $answeredCount, 'avg_score' => $avgScore,
            'labels' => array_keys($keywords), 'values' => array_values($keywords),
            'percentages' => [], 'matrix' => [], 'sub_items' => [], 'numeric_summary' => null, 'sample_texts' => $texts->take(6)->all(),
        ];
    }

    public function extractTopKeywords(array $texts, int $limit = 8): array
    {
        $stopWords = ['yang', 'dan', 'untuk', 'dengan', 'pada', 'adalah', 'dalam', 'tidak', 'ada', 'sudah', 'sangat', 'bisa', 'dapat', 'akan', 'saya', 'kami', 'anda', 'uji', 'coba', 'jawaban'];
        $wordCounts = [];
        foreach ($texts as $text) {
            $clean = strtolower(preg_replace('/[^a-zA-Z0-9\s]/u', ' ', (string) $text));
            foreach (preg_split('/\s+/', $clean, -1, PREG_SPLIT_NO_EMPTY) as $w) {
                if (strlen($w) < 3 || in_array($w, $stopWords, true)) {
                    continue;
                }
                $wordCounts[$w] = ($wordCounts[$w] ?? 0) + 1;
            }
        }
        arsort($wordCounts);
        return array_slice($wordCounts, 0, $limit, true);
    }
}
