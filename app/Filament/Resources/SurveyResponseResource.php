<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SurveyResponseResource\Pages;
use App\Models\AppModule;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SurveyResponseResource extends Resource
{
    protected static ?string $model = Survey::class;
    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?string $navigationGroup = 'Data Respons & Analisis';
    protected static ?string $navigationLabel = 'Data Respons & Moderasi';
    protected static ?string $modelLabel = 'Data Respons Survei';
    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Tables\Actions\Action::make('delete_all_test_responses')
                    ->label('Bersihkan Semua Data Uji Coba')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Seluruh Respons Uji Coba?')
                    ->modalDescription('Semua respons berstatus Uji Coba dari seluruh survei akan dipindahkan ke tempat sampah (Soft Delete).')
                    ->action(function () {
                        $count = SurveyResponse::where('is_test', true)->delete();
                        Notification::make()
                            ->title('Data Uji Coba Dibersihkan')
                            ->body("Sebanyak {$count} respons uji coba telah dihapus sementara.")
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Instrumen Survei / Monev / Asesmen')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->description(fn (Survey $record): string => $record->questions()->count() . ' Pertanyaan • Kode: ' . $record->short_code),
                Tables\Columns\TextColumn::make('module_type')
                    ->label('Modul')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AppModule::where('code', $state)->value('name') ?? $state)
                    ->color(fn (string $state): string => AppModule::where('code', $state)->value('badge_color') ?? 'gray'),
                Tables\Columns\TextColumn::make('responses_count')
                    ->label('Total Responden')
                    ->counts('responses')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn ($state) => $state . ' Responden'),
                Tables\Columns\TextColumn::make('official_vs_test')
                    ->label('Rincian Data')
                    ->getStateUsing(function (Survey $record): string {
                        $official = $record->responses()->where('is_test', false)->count();
                        $test = $record->responses()->where('is_test', true)->count();
                        return "{$official} Resmi • {$test} Uji Coba";
                    }),
                Tables\Columns\TextColumn::make('avg_score_info')
                    ->label('Rata Skor (Khusus Asesmen)')
                    ->getStateUsing(function (Survey $record): string {
                        $hasScoring = (bool) AppModule::where('code', $record->module_type)->value('use_assessment_standard')
                            || ! empty($record->assessment_standard_id);
                        if (! $hasScoring) {
                            return 'Non-Skor';
                        }
                        $avg = $record->responses()->avg('total_score');
                        return $avg !== null ? number_format((float) $avg, 2) : '0.00';
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Non-Skor' ? 'gray' : 'info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('module_type')
                    ->label('Modul')
                    ->options(fn () => AppModule::pluck('name', 'code')),
            ])
            ->actions([
                Tables\Actions\Action::make('open_responses_table')
                    ->label('Tabel Jawaban (Spreadsheet)')
                    ->icon('heroicon-o-table-cells')
                    ->color('primary')
                    ->button()
                    ->url(fn (Survey $record): string => static::getUrl('detail', ['record' => $record->id])),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSurveyResponses::route('/'),
            'detail' => Pages\SurveyResponsesDetailPage::route('/{record}/detail'),
        ];
    }
}
