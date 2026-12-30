<?php

namespace App\Services\Analytics;

use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\Survey;
use Illuminate\Support\Str;

class AdvancedAnalyticsService
{
    public function __construct(protected SurveyAnalyticsService $baseAnalytics)
    {
    }

    public function getQuestionLevelStats(Survey $survey, bool $includeTest = false): array
    {
        $overview = $this->baseAnalytics->getSurveyOverview($survey, [
            'include_test' => $includeTest,
        ]);

        $results = [];
        foreach ($overview['questions'] as $q) {
            if (($q['mode'] ?? '') === 'display') {
                continue;
            }

            $breakdown = [];
            $labels = $q['labels'] ?? [];
            $values = $q['values'] ?? [];
            $percentages = $q['percentages'] ?? [];

            foreach ($labels as $idx => $label) {
                $breakdown[] = [
                    'label' => $label,
                    'count' => $values[$idx] ?? 0,
                    'percentage' => $percentages[$idx] ?? 0,
                ];
            }

            $results[] = [
                'id' => $q['id'],
                'number' => $q['number'],
                'question_text' => $q['text'],
                'question_type' => $q['type_label'] ?? $q['mode'],
                'mode' => $q['mode'],
                'answered_count' => $q['answered_count'] ?? 0,
                'avg_score' => $q['avg_score'] ?? null,
                'breakdown' => $breakdown,
                'text_samples' => $q['text_samples'] ?? [],
            ];
        }

        return $results;
    }

    public function generateAutomatedNarrative(Survey $survey, array $qStats = [], bool $includeTest = false): array
    {
        $exec = $this->generateExecutiveNarrative($survey, [
            'include_test' => $includeTest,
        ]);

        return array_merge($exec, [
            'summary_text' => $exec['opening'],
            'highlights' => array_map(
                fn ($s) => "Butir #{$s['number']} ({$s['question']}): {$s['display_metric']}",
                $exec['top_strengths'] ?? []
            ),
            'action_items' => array_map(
                fn ($r) => "[Butir #{$r['number']}] {$r['action']}",
                $exec['recommendations'] ?? []
            ),
        ]);
    }
    public function buildCrossTab(Survey $survey, int $rowQuestionId, int $colQuestionId, array $filters = []): array
    {
        $rowQuestion = Question::with(['reusableLabel', 'typeDefinition'])->findOrFail($rowQuestionId);
        $colQuestion = Question::with(['reusableLabel', 'typeDefinition'])->findOrFail($colQuestionId);

        $responseIds = $this->baseAnalytics
            ->buildFilteredResponseQuery($survey->id, $filters)
            ->pluck('id');

        $rowLabels = $this->extractOptionMap($rowQuestion);
        $colLabels = $this->extractOptionMap($colQuestion);

        $rowAnswers = ResponseAnswer::where('question_id', $rowQuestionId)
            ->whereIn('survey_response_id', $responseIds)
            ->get()
            ->keyBy('survey_response_id');

        $colAnswers = ResponseAnswer::where('question_id', $colQuestionId)
            ->whereIn('survey_response_id', $responseIds)
            ->get()
            ->keyBy('survey_response_id');

        $matrix = [];
        $colTotals = [];
        $grandTotal = 0;

        foreach ($responseIds as $respId) {
            if (! isset($rowAnswers[$respId]) || ! isset($colAnswers[$respId])) {
                continue;
            }
            $rKeys = $this->extractAnswerKeys($rowAnswers[$respId]);
            $cKeys = $this->extractAnswerKeys($colAnswers[$respId]);

            foreach ($rKeys as $rk) {
                $rName = $rowLabels[$rk] ?? $rk;
                if ($rName === '') {
                    continue;
                }
                foreach ($cKeys as $ck) {
                    $cName = $colLabels[$ck] ?? $ck;
                    if ($cName === '') {
                        continue;
                    }
                    $matrix[$rName][$cName] = ($matrix[$rName][$cName] ?? 0) + 1;
                    $colTotals[$cName] = ($colTotals[$cName] ?? 0) + 1;
                    $grandTotal++;
                }
            }
        }

        $allRowNames = array_values(array_unique(array_merge(array_values($rowLabels), array_keys($matrix))));
        $allColNames = array_values(array_unique(array_merge(array_values($colLabels), array_keys($colTotals))));

        $rowsOutput = [];
        foreach ($allRowNames as $rName) {
            $cells = [];
            $rowSum = 0;
            foreach ($allColNames as $cName) {
                $cnt = $matrix[$rName][$cName] ?? 0;
                $cells[$cName] = $cnt;
                $rowSum += $cnt;
            }
            $rowsOutput[] = [
                'label' => $rName,
                'cells' => $cells,
                'total' => $rowSum,
            ];
        }

        return [
            'row_question' => $rowQuestion->question_text,
            'col_question' => $colQuestion->question_text,
            'columns' => $allColNames,
            'rows' => $rowsOutput,
            'col_totals' => $colTotals,
            'grand_total' => $grandTotal,
            'insight' => $this->buildCrossTabInsight($rowsOutput, $allColNames),
        ];
    }

    public function generateExecutiveNarrative(Survey $survey, array $filters = []): array
    {
        $overview = $this->baseAnalytics->getSurveyOverview($survey, $filters);
        $total = $overview['total_responses'];
        $hasScoring = $overview['has_scoring'];
        $avgScore = $overview['average_score'];

        $activeQuestions = array_values(array_filter($overview['questions'], fn ($q) => $q['mode'] !== 'display'));
        $totalQuestions = count($activeQuestions);

        $totalAnsweredSlots = array_sum(array_column($activeQuestions, 'answered_count'));
        $maxSlots = $total * max(1, $totalQuestions);
        $completionRate = $maxSlots > 0 ? round(($totalAnsweredSlots / $maxSlots) * 100, 1) : 0;

        $rankedIndicators = [];
        $openTextKeywords = [];
        $openTextSamples = [];

        foreach ($activeQuestions as $q) {
            if ($q['mode'] === 'choice' && count($q['values']) > 0) {
                $maxVal = max($q['values']);
                $maxIdx = array_search($maxVal, $q['values'], true);
                $topOpt = $q['labels'][$maxIdx] ?? '-';
                $topPct = (float) ($q['percentages'][$maxIdx] ?? 0);
                $rankedIndicators[] = [
                    'number' => $q['number'],
                    'short_label' => 'Butir #' . $q['number'],
                    'question' => $q['text'],
                    'dominant' => $topOpt,
                    'score_metric' => $hasScoring && $q['avg_score'] !== null ? (float) $q['avg_score'] : $topPct,
                    'display_metric' => $hasScoring && $q['avg_score'] !== null
                        ? 'Skor ' . number_format((float) $q['avg_score'], 2) . " ({$topOpt}: {$topPct}%)"
                        : "{$topOpt} ({$topPct}%)",
                    'pct' => $topPct,
                ];
            } elseif ($q['mode'] === 'text' && $this->isAspirationQuestion($q)) {
                foreach ($q['labels'] ?? [] as $idx => $word) {
                    $cleanWord = mb_strtolower(trim((string) $word));
                    if (
                        mb_strlen($cleanWord) < 4
                        || preg_match('/^(p\d+|q\d+|kom|drs|prof|spd|mpd|sh|mh|se|mm|st|mt)$/i', $cleanWord)
                    ) {
                        continue;
                    }
                    $openTextKeywords[$cleanWord] = ($openTextKeywords[$cleanWord] ?? 0) + ($q['values'][$idx] ?? 1);
                }

                $samples = $q['sample_texts'] ?? ($q['text_samples'] ?? []);
                foreach (array_slice($samples, 0, 2) as $sample) {
                    $cleanSample = trim(is_array($sample) ? ($sample['text'] ?? '') : (string) $sample);
                    if ($cleanSample !== '' && count($openTextSamples) < 6) {
                        $openTextSamples[] = [
                            'number' => $q['number'],
                            'question' => Str::limit($q['text'], 70),
                            'quote' => Str::limit($cleanSample, 160),
                        ];
                    }
                }
            }
        }
        usort($rankedIndicators, fn ($a, $b) => $b['score_metric'] <=> $a['score_metric']);
        $topStrengths = array_slice($rankedIndicators, 0, 5);
        $topWeaknesses = count($rankedIndicators) > 5 ? array_slice(array_reverse($rankedIndicators), 0, 5) : [];

        arsort($openTextKeywords);
        $topKeywords = array_slice($openTextKeywords, 0, 8, true);

        $recommendations = [];
        foreach (array_slice($topWeaknesses, 0, 4) as $wk) {
            $cleanTitle = preg_replace('/^\[[^\]]+\]\s*/', '', $wk['question']);
            $recommendations[] = [
                'number' => $wk['number'],
                'focus' => Str::limit($cleanTitle, 90),
                'action' => "Lakukan evaluasi teknis, penyederhanaan prosedur, serta peningkatan kualitas pendampingan pada aspek \"{$cleanTitle}\" guna meningkatkan capaian dari posisi saat ini ({$wk['display_metric']}).",
            ];
        }

        $opening = "Instrumen \"{$survey->title}\" telah menghimpun {$total} responden dengan tingkat kelengkapan pengisian sebesar {$completionRate}%. ";
        if ($hasScoring && $avgScore !== null) {
            $opening .= 'Rata-rata indeks capaian keseluruhan berada pada nilai ' . number_format((float) $avgScore, 2) . '. ';
        }
        if (count($topStrengths) > 0) {
            $first = $topStrengths[0];
            $opening .= "Indikator dengan respons dominan tertinggi terdapat pada Butir #{$first['number']} ({$first['display_metric']}).";
        }

        $chartSlice = array_slice($rankedIndicators, 0, 10);

        $plainLines = [
            'RINGKASAN EKSEKUTIF HASIL ANALISIS',
            "Instrumen: {$survey->title}",
            "Total Responden: {$total} | Kelengkapan Pengisian: {$completionRate}%",
            '',
            '1. GAMBARAN UMUM & SOROTAN UTAMA',
            $opening,
            '',
            '2. INDIKATOR UNGGULAN (TOP 5)',
        ];
        foreach ($topStrengths as $s) {
            $plainLines[] = "- Butir #{$s['number']}: {$s['question']} -> {$s['display_metric']}";
        }
        if (count($recommendations) > 0) {
            $plainLines[] = '';
            $plainLines[] = '3. REKOMENDASI TINDAK LANJUT PRIORITAS';
            foreach ($recommendations as $rec) {
                $plainLines[] = "- [Butir #{$rec['number']}] {$rec['action']}";
            }
        }

        return [
            'survey_title' => $survey->title,
            'total_responses' => $total,
            'total_questions' => $totalQuestions,
            'completion_rate' => $completionRate,
            'has_scoring' => $hasScoring,
            'average_score' => $avgScore,
            'opening' => $opening,
            'top_strengths' => $topStrengths,
            'top_weaknesses' => $topWeaknesses,
            'recommendations' => $recommendations,
            'top_keywords' => $topKeywords,
            'open_text_samples' => $openTextSamples,
            'chart_labels' => array_column($chartSlice, 'short_label'),
            'chart_values' => array_column($chartSlice, 'pct'),
            'plain_text' => implode("\n", $plainLines),
        ];
    }

    protected function isAspirationQuestion(array $q): bool
    {
        $title = mb_strtolower((string) ($q['text'] ?? ''));
        $typeName = mb_strtolower((string) ($q['type_name'] ?? ($q['type_label'] ?? '')));

        $identityPattern = '/\b(nama|nik|nip|nrp|nim|email|surel|telepon|telp|hp|whatsapp|wa|alamat|jabatan|instansi|unit kerja|tanggal|kode|nomor|no\.)\b/i';
        if (preg_match($identityPattern, $title)) {
            return false;
        }

        if (str_contains($typeName, 'long') || str_contains($typeName, 'paragraf') || str_contains($typeName, 'essay') || str_contains($typeName, 'uraian')) {
            return true;
        }

        return (bool) preg_match('/\b(saran|masukan|kritik|harapan|kendala|hambatan|komentar|alasan|pendapat|aspirasi|rekomendasi|evaluasi|perbaikan|catatan|jelaskan|mengapa)\b/i', $title);
    }

    protected function buildCrossTabInsight(array $rowsOutput, array $columns): string
    {
        $bestRow = '';
        $bestCol = '';
        $bestVal = 0;

        foreach ($rowsOutput as $r) {
            foreach ($columns as $c) {
                $v = $r['cells'][$c] ?? 0;
                if ($v > $bestVal) {
                    $bestVal = $v;
                    $bestRow = $r['label'];
                    $bestCol = $c;
                }
            }
        }

        if ($bestVal === 0) {
            return 'Belum ditemukan irisan jawaban yang cukup untuk menyimpulkan pola hubungan antar kedua variabel.';
        }

        return "Konsentrasi responden tertinggi ({$bestVal} responden) berada pada irisan kategori \"{$bestRow}\" dengan pilihan \"{$bestCol}\".";
    }

    protected function extractOptionMap(Question $question): array
    {
        $map = [];
        foreach ($this->baseAnalytics->resolveQuestionOptions($question) as $opt) {
            $map[(string) $opt['value']] = $opt['label'];
        }
        return $map;
    }

    protected function extractAnswerKeys(ResponseAnswer $answer): array
    {
        if (is_array($answer->answer_json) && ! empty($answer->answer_json)) {
            return array_values(array_map('strval', array_filter($answer->answer_json, fn ($v) => ! is_array($v))));
        }
        return $answer->answer_text !== null && $answer->answer_text !== '' ? [(string) $answer->answer_text] : [];
    }
}
