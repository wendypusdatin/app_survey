<?php

namespace App\Http\Controllers;

use App\Models\AppModule;
use App\Models\FrontpageSetting;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function index(Request $request): View
    {
        $setting = FrontpageSetting::current();
        $modules = AppModule::where('is_active', true)->orderBy('id')->get();

        $selectedModule = trim((string) $request->query('modul', ''));
        $search = trim((string) $request->query('q', ''));
        $limitPerCategory = $selectedModule !== '' ? 50 : ($setting->items_per_category ?: 6);

        $baseQuery = Survey::with(['group'])
            ->withCount(['questions' => fn ($q) => $q->where('is_active', true)])
            ->where('visibility', 'public')
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->when($search !== '', fn ($q) => $q->where('title', 'ilike', '%' . $search . '%'));

        $allPublishedSurveys = (clone $baseQuery)
            ->orderByDesc('created_at')
            ->get();

        $groupedSections = [];
        foreach ($modules as $mod) {
            if ($selectedModule !== '' && $selectedModule !== $mod->code) {
                continue;
            }

            $items = $allPublishedSurveys->where('module_type', $mod->code)->values();
            if ($items->isNotEmpty()) {
                $groupedSections[] = [
                    'module' => $mod,
                    'total_count' => $items->count(),
                    'items' => $items->take($limitPerCategory),
                ];
            }
        }

        $activeFilterModules = $modules->filter(function ($mod) use ($allPublishedSurveys) {
            return $allPublishedSurveys->where('module_type', $mod->code)->isNotEmpty();
        })->values();

        $stats = [
            'active_surveys' => Survey::where('visibility', 'public')->where('status', 'published')->count(),
            'total_responses' => SurveyResponse::where('is_test', false)->count(),
            'total_modules' => $activeFilterModules->count(),
        ];

        return view('frontend.home', compact(
            'setting',
            'groupedSections',
            'activeFilterModules',
            'stats',
            'selectedModule',
            'search'
        ));
    }

    public function resolveShortCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'short_code' => ['required', 'string', 'regex:/^[a-zA-Z0-9\-]+$/', 'max:16'],
        ]);

        $code = strtolower(trim($validated['short_code']));
        $survey = Survey::whereRaw('LOWER(short_code) = ?', [$code])->first();

        if (!$survey) {
            return back()->withErrors([
                'short_code' => 'Kode akses instrumen tidak ditemukan. Periksa kembali kode Anda.',
            ]);
        }

        return redirect()->route('survey.fill', ['shortCode' => $survey->short_code]);
    }
}
