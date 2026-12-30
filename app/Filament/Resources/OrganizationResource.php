<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrganizationResource\Pages;
use App\Imports\OrganizationsImport;
use App\Models\Organization;
use App\Models\Region;
use App\Services\Security\FileSecurityService;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class OrganizationResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = Organization::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Data Master Referensi';
    protected static ?string $navigationLabel = 'Organisasi / Instansi';
    protected static ?string $modelLabel = 'Organisasi';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Organisasi / Lembaga')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Organisasi')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('category')
                            ->label('Kategori')
                            ->placeholder('Instansi Pemerintah / Swasta / Pendidikan / NGO')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Organisasi / Lembaga / Instansi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('email')
                            ->label('Email Resmi')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Nomor Telepon')
                            ->tel()
                            ->maxLength(30),
                    ]),

                Forms\Components\Section::make('Lokasi Wilayah (Standar Dukcapil)')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('province_code')
                            ->label('Provinsi')
                            ->searchable()
                            ->options(fn () => Region::provinces()->orderBy('name')->pluck('name', 'code'))
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set) {
                                $set('regency_code', null);
                                $set('district_code', null);
                            }),
                        Forms\Components\Select::make('regency_code')
                            ->label('Kabupaten / Kota')
                            ->searchable()
                            ->options(fn (Forms\Get $get) => $get('province_code')
                                ? Region::regencies($get('province_code'))->orderBy('name')->pluck('name', 'code')
                                : [])
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('district_code', null)),
                        Forms\Components\Select::make('district_code')
                            ->label('Kecamatan')
                            ->searchable()
                            ->options(fn (Forms\Get $get) => $get('regency_code')
                                ? Region::districts($get('regency_code'))->orderBy('name')->pluck('name', 'code')
                                : []),
                        Forms\Components\Textarea::make('address')
                            ->label('Alamat Lengkap')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->headerActions([
                Tables\Actions\Action::make('import_organizations')
                    ->label('Import Excel / CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('File Excel (.xlsx, .xls) atau CSV (.csv)')
                            ->helperText('Header kolom yang didukung: kode, nama_organisasi, kategori, kode_provinsi, kode_kabkota, kode_kecamatan, alamat, email, telepon')
                            ->disk('local')
                            ->directory('temp-imports')
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->maxSize(5120)
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $relativePath = $data['file'];
                        $fullPath = Storage::disk('local')->path($relativePath);

                        try {
                            $uploadedFile = new \Illuminate\Http\UploadedFile(
                                $fullPath,
                                basename($fullPath),
                                mime_content_type($fullPath) ?: null,
                                null,
                                true
                            );
                            app(FileSecurityService::class)->validateSafeFile($uploadedFile);

                            $import = new OrganizationsImport();
                            Excel::import($import, $fullPath);

                            Notification::make()
                                ->title('Import Organisasi Berhasil')
                                ->body("Sebanyak {$import->importedCount} data organisasi berhasil diproses.")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Import Ditolak / Gagal')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }
                    }),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Organisasi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('province.name')
                    ->label('Provinsi')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('regency.name')
                    ->label('Kab/Kota')
                    ->toggleable(),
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
            'index' => Pages\ListOrganizations::route('/'),
            'create' => Pages\CreateOrganization::route('/create'),
            'edit' => Pages\EditOrganization::route('/{record}/edit'),
        ];
    }
}
