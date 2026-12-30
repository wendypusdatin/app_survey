<?php

namespace App\Filament\Pages\Analytics;

use App\Models\Question;
use App\Models\Survey;
use App\Models\SurveyGroup;
use App\Models\SurveyResponse;
use App\Services\Analytics\AdvancedAnalyticsService;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\WithPagination;

class CrossTabNarrativePage extends Page implements HasForms
{
    use InteractsWithForms;
    use WithPagination;

    protected static ?string $navigationIcon = 'heroicon-o-table-cells';
    protected static ?string $navigationLabel = 'Cross-Tab & Narasi Otomatis';
    protected static ?string $title = 'Ringkasan Eksekutif & Tabulasi Silang';
    protected static string $view = 'filament.pages.analytics.cross-tab-narrative-page';

    public ?array $data = [];
    public ?array $crossTabData = null;
    public ?array $narrativeData = null;
    public array $globalSummary = [];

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

        if ($defaultSurveyId) {
            $this->selectSurveyForAnalysis((int) $defaultSurveyId);
        }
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

    public function selectSurveyForAnalysis(int $surveyId): void
    {
        $choiceQuestions = Question::where('survey_id', $surveyId)
            ->where('is_active', true)
            ->whereNotIn('question_type', ['text_display', 'short_text', 'long_text', 'huge_text', 'file_upload'])
            ->orderBy('sort_order')
            ->limit(2)
            ->pluck('id')
            ->values();

        $this->form->fill([
            'survey_id' => $surveyId,
            'row_question_id' => $choiceQuestions[0] ?? null,
            'col_question_id' => $choiceQuestions[1] ?? ($choiceQuestions[0] ?? null),
            'include_test' => $this->data['include_test'] ?? true,
            'date_from' => $this->data['date_from'] ?? null,
            'date_until' => $this->data['date_until'] ?? null,
        ]);

        $this->runAnalysis();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Filter & Variabel Perbandingan Silang (Cross-Tab)')
                    ->columns(3)
                    ->schema([
                        Select::make('survey_id')
                            ->label('Instrumen Survei')
                            ->options(fn () => Survey::orderBy('title')->pluck('title', 'id')->map(fn ($t) => Str::limit(strip_tags($t), 55)))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state) => $state ? $this->selectSurveyForAnalysis((int) $state) : null),
                        Select::make('row_question_id')
                            ->label('Variabel Baris (Cross-Tab)')
                            ->options(fn (Get $get) => $this->getCategoricalQuestionOptions($get('survey_id')))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->runAnalysis()),
                        Select::make('col_question_id')
                            ->label('Variabel Kolom (Cross-Tab)')
                            ->options(fn (Get $get) => $this->getCategoricalQuestionOptions($get('survey_id')))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn () => $this->runAnalysis()),
                        DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->live()
                            ->afterStateUpdated(fn () => $this->runAnalysis()),
                        DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->live()
                            ->afterStateUpdated(fn () => $this->runAnalysis()),
                        Checkbox::make('include_test')
                            ->label('Sertakan Data Uji Coba')
                            ->default(true)
                            ->inline(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->runAnalysis()),
                        Actions::make([
                            Action::make('apply_filter')
                                ->label('🔄 Terapkan Filter & Hitung Ulang')
                                ->color('primary')
                                ->action(fn () => $this->runAnalysis()),
                        ])->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getCategoricalQuestionOptions($surveyId): array
    {
        if (! $surveyId) {
            return [];
        }

        return Question::where('survey_id', $surveyId)
            ->where('is_active', true)
            ->whereNotIn('question_type', ['text_display', 'file_upload'])
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(function ($q, $idx) {
                $num = $idx + 1;
                $clean = Str::limit(trim(strip_tags($q->question_text)), 55);
                return [$q->id => "#{$num} {$clean}"];
            })
            ->all();
    }

    public function runAnalysis(): void
    {
        $state = $this->form->getState();
        if (empty($state['survey_id'])) {
            $this->narrativeData = null;
            $this->crossTabData = null;
            return;
        }

        $survey = Survey::findOrFail($state['survey_id']);
        $service = app(AdvancedAnalyticsService::class);
        $filters = [
            'include_test' => $state['include_test'] ?? false,
            'date_from' => $state['date_from'] ?? null,
            'date_until' => $state['date_until'] ?? null,
        ];

        $this->narrativeData = $service->generateExecutiveNarrative($survey, $filters);

        if (! empty($state['row_question_id']) && ! empty($state['col_question_id'])) {
            $this->crossTabData = $service->buildCrossTab(
                $survey,
                (int) $state['row_question_id'],
                (int) $state['col_question_id'],
                $filters
            );
        } else {
            $this->crossTabData = null;
        }

        $this->dispatch('crosstab-updated');
    }
}
