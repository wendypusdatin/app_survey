<?php

namespace App\Http\Controllers;

use App\Models\FrontpageSetting;
use App\Models\Organization;
use App\Models\Region;
use App\Models\ResponseAnswer;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SurveyFillController extends Controller
{
    public function show(string $shortCode): View
    {
        $survey = Survey::with([
            'assessmentStandard',
            'questionGroups' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'questions' => fn ($q) => $q->where('is_active', true)->with(['reusableLabel', 'typeDefinition'])->orderBy('sort_order'),
        ])->whereRaw('LOWER(short_code) = ?', [strtolower($shortCode)])->firstOrFail();

        if ($survey->status !== 'published') {
            abort(403, 'Instrumen ini belum dibuka atau sudah ditutup.');
        }

        if ($survey->starts_at && now()->lt($survey->starts_at)) {
            abort(403, 'Waktu pengisian instrumen ini belum dimulai.');
        }

        if ($survey->ends_at && now()->gt($survey->ends_at)) {
            abort(403, 'Batas waktu pengisian instrumen ini telah berakhir.');
        }

        if ($survey->max_responses && $survey->responses()->where('is_test', false)->count() >= $survey->max_responses) {
            abort(403, 'Kuota responden untuk instrumen ini telah terpenuhi.');
        }

        $setting = FrontpageSetting::current();
        $hasRegionQuestion = $survey->questions->contains(fn ($q) => str_contains((string) $q->question_type, 'region'));
        $hasOrgQuestion = $survey->questions->contains(fn ($q) => str_contains((string) $q->question_type, 'organization'));

        $provinces = ($survey->require_region || $hasRegionQuestion) ? Region::provinces()->orderBy('name')->get() : collect();
        $organizations = ($survey->require_organization || $hasOrgQuestion) ? Organization::where('is_active', true)->orderBy('name')->get() : collect();

        return view('frontend.survey-fill', compact('survey', 'setting', 'provinces', 'organizations'));
    }

    public function regions(Request $request): JsonResponse
    {
        $level = $request->query('level');
        $parent = $request->query('parent');

        $items = match ($level) {
            'regency' => Region::regencies($parent)->orderBy('name')->get(['code', 'name']),
            'district' => Region::districts($parent)->orderBy('name')->get(['code', 'name']),
            default => collect(),
        };

        return response()->json($items);
    }

    public function submit(Request $request, string $shortCode): RedirectResponse
    {
        $survey = Survey::with([
            'assessmentStandard',
            'questions' => fn ($q) => $q->where('is_active', true)->with(['reusableLabel', 'typeDefinition'])->orderBy('sort_order'),
        ])->whereRaw('LOWER(short_code) = ?', [strtolower($shortCode)])->firstOrFail();

        if ($survey->status !== 'published') {
            abort(403, 'Instrumen tidak aktif.');
        }

        if (! $survey->allow_multiple_submissions && $request->session()->has('submitted_survey_' . $survey->id)) {
            return back()->withErrors(['general' => 'Anda sudah mengirimkan jawaban untuk instrumen ini.']);
        }

        $rules = [
            'respondent_name' => ['nullable', 'string', 'max:150'],
            'respondent_email' => ['nullable', 'email', 'max:150'],
            'province_code' => [$survey->require_region ? 'required' : 'nullable', 'string', 'max:20'],
            'regency_code' => [$survey->require_region ? 'required' : 'nullable', 'string', 'max:20'],
            'district_code' => ['nullable', 'string', 'max:20'],
            'organization_id' => [$survey->require_organization ? 'required' : 'nullable', 'exists:organizations,id'],
        ];

        foreach ($survey->questions as $question) {
            $fieldKey = 'answers.' . $question->id;
            $reqRule = $question->is_required ? 'required' : 'nullable';
            $catCode = $question->typeDefinition?->category_code ?? '';
            $caps = $question->typeDefinition?->builder_capabilities ?? [];

            $isArrayInput = ! empty($caps['matrix_rows'])
                || $catCode === 'multiple_choice'
                || in_array($question->question_type, ['multiple_choice', 'array', 'ranking'], true)
                || str_contains((string) $question->question_type, 'multiple')
                || str_contains((string) $question->question_type, 'ranking')
                || str_contains((string) $question->question_type, 'region');

            $rules[$fieldKey] = $isArrayInput ? [$reqRule, 'array'] : [$reqRule, 'string', 'max:5000'];
        }

        $validated = $request->validate($rules);
        $responseRecord = DB::transaction(function () use ($request, $survey, $validated) {
            $response = SurveyResponse::create([
                'survey_id' => $survey->id,
                'user_id' => auth()->id(),
                'organization_id' => $validated['organization_id'] ?? null,
                'province_code' => $validated['province_code'] ?? null,
                'regency_code' => $validated['regency_code'] ?? null,
                'district_code' => $validated['district_code'] ?? null,
                'respondent_name' => $validated['respondent_name'] ?? null,
                'respondent_email' => $validated['respondent_email'] ?? null,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'is_test' => auth()->check(),
                'submitted_at' => now(),
            ]);

            $totalScore = 0.0;
            $rawAnswers = $validated['answers'] ?? [];

            foreach ($survey->questions as $question) {
                $val = $rawAnswers[$question->id] ?? null;
                if ($val === null || $val === '' || $val === []) {
                    continue;
                }

                $answerText = null;
                $answerJson = null;
                $qScore = 0.0;
                $caps = $question->typeDefinition?->builder_capabilities ?? [];
                $weight = (float) ($question->weight ?: 1);

                if (! empty($caps['dual_scale']) && is_array($val)) {
                    $answerJson = $val;
                    $cols1 = collect($question->matrix_columns ?? []);
                    $cols2 = collect($question->matrix_columns_secondary ?? []);
                    foreach ($answerJson as $rowAnswer) {
                        if (is_array($rowAnswer)) {
                            $m1 = $cols1->firstWhere('value', (string) ($rowAnswer['scale_1'] ?? ''));
                            $m2 = $cols2->firstWhere('value', (string) ($rowAnswer['scale_2'] ?? ''));
                            $qScore += (float) ($m1['score'] ?? 0) + (float) ($m2['score'] ?? 0);
                        }
                    }
                    $qScore *= $weight;
                } elseif (! empty($caps['matrix_rows']) && is_array($val)) {
                    $answerJson = $val;
                    $cols = collect($question->matrix_columns ?? []);
                    foreach ($answerJson as $colVal) {
                        $matched = $cols->firstWhere('value', (string) $colVal);
                        $qScore += (float) ($matched['score'] ?? 0);
                    }
                    $qScore *= $weight;
                } elseif (is_array($val)) {
                    $answerJson = $val;
                    $opts = collect($question->getEffectiveOptions());
                    foreach ($answerJson as $chosenVal) {
                        $matched = $opts->firstWhere('value', (string) $chosenVal);
                        $qScore += (float) ($matched['score'] ?? 0);
                    }
                    $qScore *= $weight;
                } else {
                    $answerText = (string) $val;
                    if (! empty($caps['options'])) {
                        $opts = collect($question->getEffectiveOptions());
                        $matched = $opts->firstWhere('value', $answerText);
                        $qScore = (float) ($matched['score'] ?? 0) * $weight;
                    } elseif (is_numeric($answerText) && in_array($question->question_type, ['number', 'slider', 'rating_star', 'rating_scale'], true)) {
                        $qScore = (float) $answerText * $weight;
                    }
                }

                $totalScore += $qScore;

                ResponseAnswer::create([
                    'survey_response_id' => $response->id,
                    'question_id' => $question->id,
                    'answer_text' => $answerText,
                    'answer_json' => $answerJson,
                    'score' => $qScore,
                ]);
            }

            $assessmentResult = null;
            if ($survey->assessmentStandard) {
                $assessmentResult = $survey->assessmentStandard->evaluateScore($totalScore);
            }

            $response->update([
                'total_score' => $totalScore,
                'assessment_result' => $assessmentResult,
            ]);

            return $response;
        });

        $request->session()->put('submitted_survey_' . $survey->id, true);

        return redirect()->route('survey.thankyou', [
            'shortCode' => $survey->short_code,
            'token' => $responseRecord->respondent_token,
        ]);
    }

    public function thankyou(Request $request, string $shortCode): View
    {
        $survey = Survey::with('assessmentStandard')
            ->whereRaw('LOWER(short_code) = ?', [strtolower($shortCode)])
            ->firstOrFail();

        $token = (string) $request->query('token', '');
        $response = SurveyResponse::where('survey_id', $survey->id)
            ->where('respondent_token', $token)
            ->first();

        $setting = FrontpageSetting::current();

        return view('frontend.survey-thankyou', compact('survey', 'response', 'setting'));
    }
}
