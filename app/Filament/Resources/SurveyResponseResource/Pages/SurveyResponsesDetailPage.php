<?php

namespace App\Filament\Resources\SurveyResponseResource\Pages;

use App\Filament\Resources\SurveyResponseResource;
use App\Models\AppModule;
use App\Models\Question;
use App\Models\Region;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class SurveyResponsesDetailPage extends Page
{
    protected static string $resource = SurveyResponseResource::class;
    protected static string $view = 'filament.resources.survey-response-resource.pages.survey-responses-detail-page';
    protected static ?string $title = 'Tabel Jawaban Responden';

    public Survey $survey;
    public string $testFilter = 'all';
    public ?int $selectedResponseId = null;

    public function mount(int|string $record): void
    {
        $this->survey = Survey::with([
            'assessmentStandard',
            'questions' => fn ($q) => $q->with('typeDefinition')->orderBy('sort_order'),
        ])->findOrFail($record);
    }

    public function getHasScoringProperty(): bool
    {
        return (bool) AppModule::where('code', $this->survey->module_type)->value('use_assessment_standard')
            || ! empty($this->survey->assessment_standard_id);
    }

    public function getFilteredResponsesProperty()
    {
        $query = SurveyResponse::with('answers')
            ->where('survey_id', $this->survey->id)
            ->orderByDesc('submitted_at');

        if ($this->testFilter === 'official') {
            $query->where('is_test', false);
        } elseif ($this->testFilter === 'test') {
            $query->where('is_test', true);
        }

        return $query->get();
    }

    public function getSelectedResponseProperty(): ?SurveyResponse
    {
        if (! $this->selectedResponseId) {
            return null;
        }
        return SurveyResponse::with('answers')->find($this->selectedResponseId);
    }

    public function openDetail(int $responseId): void
    {
        $this->selectedResponseId = $responseId;
    }

    public function closeDetail(): void
    {
        $this->selectedResponseId = null;
    }

    public function toggleTestStatus(int $responseId): void
    {
        $resp = SurveyResponse::find($responseId);
        if ($resp) {
            $resp->update(['is_test' => ! $resp->is_test]);
            Notification::make()->title('Status data respons diperbarui')->success()->send();
        }
    }

    public function deleteResponse(int $responseId): void
    {
        $resp = SurveyResponse::find($responseId);
        if ($resp) {
            $resp->delete();
            if ($this->selectedResponseId === $responseId) {
                $this->selectedResponseId = null;
            }
            Notification::make()->title('Respons berhasil dihapus')->success()->send();
        }
    }
    public function formatAnswerLabel(Question $question, $answerRecord): string
    {
        if (! $answerRecord) {
            return '-';
        }

        $optMap = collect($question->getEffectiveOptions())
            ->mapWithKeys(fn ($o) => [(string) ($o['value'] ?? '') => (string) ($o['label'] ?? ($o['value'] ?? ''))])
            ->all();

        $col1Map = collect($question->matrix_columns ?? [])
            ->mapWithKeys(fn ($c) => [(string) ($c['value'] ?? '') => (string) ($c['label'] ?? ($c['value'] ?? ''))])
            ->all();

        $col2Map = collect($question->matrix_columns_secondary ?? [])
            ->mapWithKeys(fn ($c) => [(string) ($c['value'] ?? '') => (string) ($c['label'] ?? ($c['value'] ?? ''))])
            ->all();

        $rowMap = collect($question->matrix_rows ?? [])
            ->mapWithKeys(fn ($r) => [(string) ($r['code'] ?? '') => (string) ($r['label'] ?? ($r['code'] ?? ''))])
            ->all();

        $json = $answerRecord->answer_json;
        $text = $answerRecord->answer_text;

        if (is_array($json) && ! empty($json)) {
            if (isset($json['province']) || isset($json['regency']) || isset($json['district'])) {
                $parts = [];
                if (! empty($json['province'])) {
                    $parts[] = Region::where('code', $json['province'])->value('name') ?? $json['province'];
                }
                if (! empty($json['regency'])) {
                    $parts[] = Region::where('code', $json['regency'])->value('name') ?? $json['regency'];
                }
                if (! empty($json['district'])) {
                    $parts[] = Region::where('code', $json['district'])->value('name') ?? $json['district'];
                }
                return implode(', ', array_filter($parts)) ?: '-';
            }

            if (array_is_list($json)) {
                return collect($json)
                    ->map(fn ($v) => $optMap[(string) $v] ?? (string) $v)
                    ->implode(', ');
            }

            $lines = [];
            foreach ($json as $rCode => $val) {
                $rLabel = $rowMap[(string) $rCode] ?? (string) $rCode;
                if (is_array($val) && (isset($val['scale_1']) || isset($val['scale_2']))) {
                    $s1 = isset($val['scale_1']) ? ($col1Map[(string) $val['scale_1']] ?? $val['scale_1']) : '-';
                    $s2 = isset($val['scale_2']) ? ($col2Map[(string) $val['scale_2']] ?? $val['scale_2']) : '-';
                    $lines[] = "{$rLabel}: [{$s1} | {$s2}]";
                } elseif (is_array($val)) {
                    $multi = collect($val)->map(fn ($v) => $col1Map[(string) $v] ?? $v)->implode(', ');
                    $lines[] = "{$rLabel}: {$multi}";
                } else {
                    $cLabel = $col1Map[(string) $val] ?? (string) $val;
                    $lines[] = "{$rLabel}: {$cLabel}";
                }
            }
            return implode(' • ', $lines);
        }

        if ($text !== null && $text !== '') {
            if (str_contains((string) $question->question_type, 'organization') && is_numeric($text)) {
                return \App\Models\Organization::where('id', $text)->value('name') ?? (string) $text;
            }
            return $optMap[(string) $text] ?? (string) $text;
        }

        return '-';
    }
}
