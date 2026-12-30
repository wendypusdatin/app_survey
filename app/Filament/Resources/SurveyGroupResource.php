<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SurveyGroupResource\Pages;
use App\Models\AppModule;
use App\Models\SurveyGroup;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SurveyGroupResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = SurveyGroup::class;
    protected static ?string $navigationIcon = 'heroicon-o-folder-open';
    protected static ?string $navigationGroup = 'Manajemen Instrumen';
    protected static ?string $navigationLabel = 'Grup Instrumen (Survey Group)';
    protected static ?string $modelLabel = 'Grup Instrumen';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Grup Instrumen')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Grup')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('module_type')
                            ->label('Jenis Modul (Dinamis)')
                            ->options(fn () => AppModule::where('is_active', true)->pluck('name', 'code'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi Grup')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Grup')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('module_type')
                    ->label('Modul')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AppModule::where('code', $state)->value('name') ?? $state)
                    ->color(fn (string $state): string => AppModule::where('code', $state)->value('badge_color') ?? 'gray'),
                Tables\Columns\TextColumn::make('surveys_count')
                    ->label('Jumlah Instrumen')
                    ->counts('surveys')
                    ->badge(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('module_type')
                    ->label('Modul')
                    ->options(fn () => AppModule::pluck('name', 'code')),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions(self::getStandardRowActions(true))
            ->bulkActions(self::getStandardBulkActions(true));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSurveyGroups::route('/'),
            'create' => Pages\CreateSurveyGroup::route('/create'),
            'edit' => Pages\EditSurveyGroup::route('/{record}/edit'),
        ];
    }
}
