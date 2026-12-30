<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssessmentStandardResource\Pages;
use App\Models\AssessmentStandard;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AssessmentStandardResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = AssessmentStandard::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Data Master Referensi';
    protected static ?string $navigationLabel = 'Standar Asesmen & Kelayakan';
    protected static ?string $modelLabel = 'Standar Asesmen';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Acuan Dasar & Ambang Batas Kelolosan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Standar')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('category')
                            ->label('Kategori Uji Kelayakan')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Standar / Acuan Ceklist')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('description')
                            ->label('Deskripsi / Dasar Hukum')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('low_max_score')
                            ->label('Batas Maksimal Skor Rendah')
                            ->numeric()
                            ->default(40.00)
                            ->required(),
                        Forms\Components\TextInput::make('medium_max_score')
                            ->label('Batas Maksimal Skor Sedang (Di atas ini = Tinggi)')
                            ->numeric()
                            ->default(75.00)
                            ->required(),
                        Forms\Components\TextInput::make('low_label')
                            ->label('Label Kategori 1')
                            ->default('Rendah')
                            ->required(),
                        Forms\Components\TextInput::make('medium_label')
                            ->label('Label Kategori 2')
                            ->default('Sedang')
                            ->required(),
                        Forms\Components\TextInput::make('high_label')
                            ->label('Label Kategori 3')
                            ->default('Tinggi')
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif Digunakan')
                            ->default(true),
                    ]),

                Forms\Components\Section::make('Daftar Butir Syarat / Acuan Ceklist')
                    ->schema([
                        Forms\Components\Repeater::make('criteria_items')
                            ->label('Butir Syarat Uji Kelayakan')
                            ->schema([
                                Forms\Components\TextInput::make('code')
                                    ->label('Kode Syarat')
                                    ->required(),
                                Forms\Components\TextInput::make('indicator')
                                    ->label('Uraian Syarat / Indikator')
                                    ->required()
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('weight')
                                    ->label('Bobot Nilai')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),
                            ])
                            ->columns(4)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Syarat Acuan'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Standar Asesmen')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('low_max_score')
                    ->label('Batas Rendah (≤)')
                    ->numeric(2),
                Tables\Columns\TextColumn::make('medium_max_score')
                    ->label('Batas Sedang (≤)')
                    ->numeric(2),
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
            'index' => Pages\ListAssessmentStandards::route('/'),
            'create' => Pages\CreateAssessmentStandard::route('/create'),
            'edit' => Pages\EditAssessmentStandard::route('/{record}/edit'),
        ];
    }
}
