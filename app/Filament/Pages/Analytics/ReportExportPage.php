<?php

namespace App\Filament\Pages\Analytics;

use App\Models\Survey;
use App\Models\SurveyGroup;
use App\Models\SurveyResponse;
use App\Services\Analytics\SurveyAnalyticsService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\WithPagination;

class ReportExportPage extends Page implements HasForms
{
    use InteractsWithForms;
    use WithPagination;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?string $navigationLabel = 'Ekspor Laporan (PDF/Excel/SPSS)';
    protected static ?string $title = 'Pusat Pelaporan & Ekspor Multi-Format';
    protected static string $view = 'filament.pages.analytics.report-export-page';

    public ?array $data = [];
    public array $globalSummary = [];
    public array $selectedSummary = [];

    public string $searchSurvey = '';
    public ?int $filterGroupId = null;

    public function mount(): void
    {
        $this->globalSummary = [
            'total_surveys' => Survey::count(),
            'total_responses' => SurveyResponse::count(),
        ];

        $defaultSurveyId = Survey::withCount('responses')
            ->orderByDesc('responses_count')
            ->value('id');

        $this->form->fill([
            'survey_id' => $defaultSurveyId,
            'include_test' => true,
            'date_from' => null,
            'date_until' => null,
        ]);

        $this->refreshSelectedSummary();
    }

    public function updatingSearchSurvey(): void
    {
        $this->resetPage();
    }

    public function updatingFilterGroupId(): void
    {
        $this->resetPage();
    }

    public function getPaginatedSurveysProperty()
    {
        return Survey::query()
            ->with('group')
            ->withCount(['questions', 'responses'])
            ->when($this->searchSurvey !== '', fn ($q) => $q->where('title', 'like', '%' . $this->searchSurvey . '%'))
            ->when($this->filterGroupId, fn ($q) => $q->where('survey_group_id', $this->filterGroupId))
            ->orderByDesc('responses_count')
            ->orderByDesc('id')
            ->paginate(5);
    }

    public function getSurveyGroupsProperty(): array
    {
        return SurveyGroup::orderBy('name')->pluck('name', 'id')->all();
    }

    public function selectSurveyForExport(int $surveyId): void
    {
        $this->data['survey_id'] = $surveyId;
        $this->refreshSelectedSummary();
    }

    public function refreshSelectedSummary(): void
    {
        $surveyId = $this->data['survey_id'] ?? null;
        if (! $surveyId) {
            $this->selectedSummary = [];
            return;
        }

        $survey = Survey::withCount('questions')->find($surveyId);
        if (! $survey) {
            $this->selectedSummary = [];
            return;
        }

        $analytics = app(SurveyAnalyticsService::class);
        $filteredCount = $analytics->buildFilteredResponseQuery($survey->id, [
            'include_test' => $this->data['include_test'] ?? false,
            'date_from' => $this->data['date_from'] ?? null,
            'date_until' => $this->data['date_until'] ?? null,
        ])->count();

        $this->selectedSummary = [
            'id' => $survey->id,
            'title' => $survey->title,
            'questions_count' => $survey->questions_count,
            'filtered_responses' => $filteredCount,
        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Konfigurasi Instrumen & Filter Data Ekspor')
                    ->columns(4)
                    ->schema([
                        Select::make('survey_id')
                            ->label('Instrumen Survei / Monev / Asesmen')
                            ->options(fn () => Survey::orderBy('title')->pluck('title', 'id')->map(fn ($t) => Str::limit(strip_tags($t), 55)))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshSelectedSummary()),
                        DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshSelectedSummary()),
                        DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshSelectedSummary()),
                        Toggle::make('include_test')
                            ->label('Sertakan Data Uji Coba')
                            ->default(true)
                            ->inline(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->refreshSelectedSummary()),
                    ]),
            ])
            ->statePath('data');
    }

    public function getExportQueryParams(): array
    {
        return array_filter([
            'include_test' => ! empty($this->data['include_test']) ? 1 : 0,
            'date_from' => $this->data['date_from'] ?? null,
            'date_until' => $this->data['date_until'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
