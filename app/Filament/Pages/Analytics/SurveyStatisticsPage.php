<?php

namespace App\Filament\Pages\Analytics;

use App\Models\Survey;
use App\Services\Analytics\SurveyAnalyticsService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class SurveyStatisticsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';
    protected static ?string $navigationGroup = 'Data Respons & Analisis';
    protected static ?string $navigationLabel = 'Statistik & Grafik Lengkap';
    protected static ?string $title = 'Dasbor Statistik & Visualisasi Grafik';
    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.analytics.survey-statistics-page';

    public ?array $filters = [];
    public ?array $analyticsData = null;

    public function mount(): void
    {
        $firstSurvey = Survey::orderByDesc('created_at')->first();
        $this->form->fill([
            'survey_id' => $firstSurvey?->id,
            'include_test' => true,
        ]);

        if ($firstSurvey) {
            $this->loadAnalytics();
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Filter Data Analisis Statistik')
                    ->columns(4)
                    ->schema([
                        Forms\Components\Select::make('survey_id')
                            ->label('Pilih Instrumen Survei / Monev / Asesmen')
                            ->options(fn () => Survey::orderByDesc('created_at')->pluck('title', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn () => $this->loadAnalytics())
                            ->columnSpan(2),
                        Forms\Components\DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->live()
                            ->afterStateUpdated(fn () => $this->loadAnalytics()),
                        Forms\Components\DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->live()
                            ->afterStateUpdated(fn () => $this->loadAnalytics()),
                        Forms\Components\Toggle::make('include_test')
                            ->label('Sertakan Data Uji Coba')
                            ->default(true)
                            ->live()
                            ->afterStateUpdated(fn () => $this->loadAnalytics())
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('filters');
    }

    public function loadAnalytics(): void
    {
        $state = $this->form->getState();
        if (empty($state['survey_id'])) {
            return;
        }

        $survey = Survey::find($state['survey_id']);
        if (! $survey) {
            return;
        }

        $this->analyticsData = app(SurveyAnalyticsService::class)->getSurveyOverview($survey, $state);
    }
}
