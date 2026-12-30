<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegionResource\Pages;
use App\Models\Region;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RegionResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = Region::class;
    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationGroup = 'Data Master Referensi';
    protected static ?string $navigationLabel = 'Wilayah (Dukcapil)';
    protected static ?string $modelLabel = 'Wilayah';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Wilayah Administratif')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('level')
                            ->label('Tingkat Wilayah')
                            ->options([
                                'province' => 'Provinsi',
                                'regency' => 'Kabupaten / Kota',
                                'district' => 'Kecamatan',
                            ])
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('parent_code')
                            ->label('Induk Wilayah')
                            ->searchable()
                            ->options(fn (Forms\Get $get) => match ($get('level')) {
                                'regency' => Region::where('level', 'province')->pluck('name', 'code'),
                                'district' => Region::where('level', 'regency')->pluck('name', 'code'),
                                default => [],
                            })
                            ->visible(fn (Forms\Get $get) => in_array($get('level'), ['regency', 'district'], true)),
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Kemendagri')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Forms\Components\TextInput::make('dukcapil_code')
                            ->label('Kode Standar Dukcapil')
                            ->maxLength(20),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Wilayah')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif Digunakan')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode Kemendagri')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('dukcapil_code')
                    ->label('Kode Dukcapil')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('level')
                    ->label('Tingkat')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'province' => 'Provinsi',
                        'regency' => 'Kab/Kota',
                        'district' => 'Kecamatan',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'province' => 'success',
                        'regency' => 'info',
                        'district' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Wilayah')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('parent.name')
                    ->label('Induk Wilayah')
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('level')
                    ->label('Tingkat Wilayah')
                    ->options([
                        'province' => 'Provinsi',
                        'regency' => 'Kabupaten / Kota',
                        'district' => 'Kecamatan',
                    ]),
            ])
            ->actions(self::getStandardRowActions(false))
            ->bulkActions(self::getStandardBulkActions(false));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRegions::route('/'),
            'create' => Pages\CreateRegion::route('/create'),
            'edit' => Pages\EditRegion::route('/{record}/edit'),
        ];
    }
}
