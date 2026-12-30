<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReusableLabelResource\Pages;
use App\Models\ReusableLabel;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReusableLabelResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = ReusableLabel::class;
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Data Master Referensi';
    protected static ?string $navigationLabel = 'Kumpulan Label Reusable';
    protected static ?string $modelLabel = 'Label Reusable';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Konfigurasi Kumpulan Label')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Kumpulan Label')
                            ->placeholder('Contoh: Skala Likert 5 Tingkat / Daftar Provinsi')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('source_type')
                            ->label('Sumber Data Label')
                            ->options([
                                'custom' => 'Input Manual (Custom Options)',
                                'region_province' => 'Otomatis: Tabel Provinsi (Dukcapil)',
                                'region_regency' => 'Otomatis: Tabel Kabupaten/Kota (Dukcapil)',
                                'region_district' => 'Otomatis: Tabel Kecamatan (Dukcapil)',
                                'organization' => 'Otomatis: Tabel Organisasi / Instansi',
                                'assessment' => 'Otomatis: Tabel Standar Asesmen / Kelayakan',
                            ])
                            ->default('custom')
                            ->required()
                            ->live(),
                        Forms\Components\Textarea::make('description')
                            ->label('Keterangan Penggunaan')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif Digunakan')
                            ->default(true),
                    ]),

                Forms\Components\Section::make('Daftar Opsi Label Manual')
                    ->visible(fn (Forms\Get $get) => $get('source_type') === 'custom')
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->label('Item Pilihan Jawaban')
                            ->schema([
                                Forms\Components\TextInput::make('value')
                                    ->label('Kode / Value (Untuk SPSS)')
                                    ->required(),
                                Forms\Components\TextInput::make('label')
                                    ->label('Teks Label Tampilan')
                                    ->required()
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('score')
                                    ->label('Bobot Skor')
                                    ->numeric()
                                    ->default(0),
                            ])
                            ->columns(4)
                            ->defaultItems(2)
                            ->addActionLabel('Tambah Opsi Label'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Kumpulan Label')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('source_type')
                    ->label('Sumber Data')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'custom' => 'Custom Manual',
                        'region_province' => 'Wilayah: Provinsi',
                        'region_regency' => 'Wilayah: Kab/Kota',
                        'region_district' => 'Wilayah: Kecamatan',
                        'organization' => 'Master Organisasi',
                        'assessment' => 'Standar Asesmen',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Kode Slug')
                    ->copyable(),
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
            'index' => Pages\ListReusableLabels::route('/'),
            'create' => Pages\CreateReusableLabel::route('/create'),
            'edit' => Pages\EditReusableLabel::route('/{record}/edit'),
        ];
    }
}
