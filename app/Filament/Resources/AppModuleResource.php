<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AppModuleResource\Pages;
use App\Models\AppModule;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AppModuleResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = AppModule::class;
    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';
    protected static ?string $navigationGroup = 'Data Master Referensi';
    protected static ?string $navigationLabel = 'Master Modul Dinamis';
    protected static ?string $modelLabel = 'Modul Aplikasi';
    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Konfigurasi Modul Aplikasi')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Modul (Unik)')
                            ->placeholder('Contoh: survey, monev, assessment, audit')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Modul Tampilan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('badge_color')
                            ->label('Warna Label Badge')
                            ->options([
                                'info' => 'Biru (Info)',
                                'success' => 'Hijau (Success)',
                                'warning' => 'Kuning/Oranye (Warning)',
                                'danger' => 'Merah (Danger)',
                                'primary' => 'Teal (Primary)',
                            ])
                            ->default('info')
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Modul Aktif')
                            ->default(true),
                        Forms\Components\Toggle::make('use_assessment_standard')
                            ->label('Gunakan Standar Penilaian Kelayakan (Rendah-Sedang-Tinggi)')
                            ->default(false),
                        Forms\Components\Toggle::make('use_period_label')
                            ->label('Gunakan Input Label Periode (Triwulan/Semester/Tahun)')
                            ->default(false),
                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi Modul')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Modul')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('use_assessment_standard')
                    ->label('Skor Kelayakan')
                    ->boolean(),
                Tables\Columns\IconColumn::make('use_period_label')
                    ->label('Periode Monev')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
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
            'index' => Pages\ListAppModules::route('/'),
            'create' => Pages\CreateAppModule::route('/create'),
            'edit' => Pages\EditAppModule::route('/{record}/edit'),
        ];
    }
}
