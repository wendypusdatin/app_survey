<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SurveyResource\Pages;
use App\Models\AppModule;
use App\Models\Survey;
use App\Traits\HasStandardTableActions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class SurveyResource extends Resource
{
    use HasStandardTableActions;

    protected static ?string $model = Survey::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Manajemen Instrumen';
    protected static ?string $navigationLabel = 'Survei, Monev & Asesmen';
    protected static ?string $modelLabel = 'Instrumen';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Konfigurasi Instrumen')
                    ->columnSpanFull()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Identitas & Modul')
                            ->icon('heroicon-o-information-circle')
                            ->columns(2)
                            ->schema([
                                Forms\Components\Select::make('module_type')
                                    ->label('Tipe Modul Aplikasi (Pilih Tujuan Instrumen)')
                                    ->options(fn () => AppModule::where('is_active', true)->pluck('name', 'code'))
                                    ->default(fn () => AppModule::where('is_active', true)->value('code'))
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live(),
                                Forms\Components\Select::make('survey_group_id')
                                    ->label('Grup Instrumen')
                                    ->relationship('group', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->label('Nama Grup Baru')
                                            ->required(),
                                        Forms\Components\Select::make('module_type')
                                            ->label('Modul')
                                            ->options(fn () => AppModule::where('is_active', true)->pluck('name', 'code'))
                                            ->required(),
                                    ]),
                                Forms\Components\Placeholder::make('module_guide')
                                    ->label('Panduan Penyusunan Instrumen Berdasarkan Modul')
                                    ->columnSpanFull()
                                    ->content(function (Forms\Get $get) {
                                        $mod = AppModule::where('code', $get('module_type'))->first();
                                        if (! $mod) {
                                            return new HtmlString('<div style="padding:10px 14px;border-radius:8px;background:#f8fafc;border:1px solid #cbd5e1;color:#475569;font-size:13px;">Silakan pilih <strong>Tipe Modul Aplikasi</strong> di atas untuk melihat panduan fungsi, aturan skoring, dan kelengkapan yang dibutuhkan.</div>');
                                        }

                                        $useScore = (bool) $mod->use_assessment_standard;
                                        $usePeriod = (bool) $mod->use_period_label;
                                        $bg = $useScore ? '#eff6ff' : ($usePeriod ? '#fefce8' : '#f0fdfa');
                                        $border = $useScore ? '#93c5fd' : ($usePeriod ? '#fde047' : '#99f6e4');
                                        $text = $useScore ? '#1e40af' : ($usePeriod ? '#854d0e' : '#115e59');

                                        $desc = e($mod->description ?: 'Instrumen pengumpulan data terstruktur sesuai kategori modul.');
                                        $scoreNote = $useScore
                                            ? '<strong>AKTIF</strong> — Setiap opsi jawaban memiliki kolom <em>Bobot &amp; Skor</em> dan otomatis dikategorikan ke predikat (Rendah / Sedang / Tinggi) sesuai Standar Penilaian.'
                                            : '<strong>NON-AKTIF</strong> — Fokus pada frekuensi &amp; persentase pilihan (tanpa kolom bobot/skor agar penyusunan lebih ringkas).';
                                        $periodNote = $usePeriod
                                            ? '<strong>AKTIF</strong> — Disarankan mengisi <em>Label Periode</em> (misal: Triwulan I 2026) untuk pelaporan berkala.'
                                            : 'Tidak memerlukan label periode khusus.';

                                        return new HtmlString(
                                            "<div style=\"padding:12px 16px;border-radius:10px;background:{$bg};border:1px solid {$border};color:{$text};font-size:13px;line-height:1.55;\">"
                                            . "<div style=\"font-weight:700;font-size:14px;margin-bottom:4px;\">ℹ️ Panduan Modul: " . e($mod->name) . "</div>"
                                            . "<div>• <strong>Kegunaan:</strong> {$desc}</div>"
                                            . "<div>• <strong>Sistem Skoring:</strong> {$scoreNote}</div>"
                                            . "<div>• <strong>Periode Pelaporan:</strong> {$periodNote}</div>"
                                            . "</div>"
                                        );
                                    }),
                                Forms\Components\TextInput::make('title')
                                    ->label('Judul Survei / Monev / Asesmen')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                Forms\Components\Select::make('assessment_standard_id')
                                    ->label('Acuan Standar Penilaian / Skoring (Rendah - Sedang - Tinggi)')
                                    ->relationship('assessmentStandard', 'name', fn ($query) => $query->where('is_active', true))
                                    ->searchable()
                                    ->preload()
                                    ->required(fn (Forms\Get $get) => (bool) AppModule::where('code', $get('module_type'))->value('use_assessment_standard'))
                                    ->visible(fn (Forms\Get $get) => (bool) AppModule::where('code', $get('module_type'))->value('use_assessment_standard'))
                                    ->helperText('Wajib dipilih untuk modul Asesmen/Evaluasi agar skor total otomatis diterjemahkan ke predikat kelayakan.'),
                                Forms\Components\TextInput::make('period_label')
                                    ->label('Label Periode (Khusus Monev/Berkala)')
                                    ->placeholder('Contoh: Triwulan I 2026 / Semester Genap')
                                    ->visible(fn (Forms\Get $get) => (bool) AppModule::where('code', $get('module_type'))->value('use_period_label')),
                                Forms\Components\Textarea::make('description')
                                    ->label('Deskripsi Singkat (Tampil di Katalog Depan)')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('welcome_message')
                                    ->label('Pesan Pembuka (Sebelum Mulai Mengisi)')
                                    ->rows(2),
                                Forms\Components\Textarea::make('closing_message')
                                    ->label('Pesan Penutup (Setelah Selesai Mengirim)')
                                    ->rows(2),
                            ]),
                        Forms\Components\Tabs\Tab::make('Akses, Short URL & Jadwal')
                            ->icon('heroicon-o-link')
                            ->columns(2)
                            ->schema([
                                Forms\Components\Select::make('visibility')
                                    ->label('Sifat Akses')
                                    ->options([
                                        'public' => 'Publik (Tampil di Halaman Depan)',
                                        'private' => 'Private (Hanya via Link / Short URL)',
                                    ])
                                    ->default('public')
                                    ->required(),
                                Forms\Components\Select::make('status')
                                    ->label('Status Publikasi')
                                    ->options([
                                        'draft' => 'Draft (Belum Dibuka)',
                                        'published' => 'Published (Aktif Menerima Respon)',
                                        'closed' => 'Closed (Ditutup)',
                                    ])
                                    ->default('draft')
                                    ->required(),
                                Forms\Components\TextInput::make('short_code')
                                    ->label('Kode Short URL (Pola: s-xxxxx)')
                                    ->prefix(url('/') . '/')
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(16)
                                    ->helperText('Kosongkan saat buat baru agar sistem otomatis membuat kode pendek (contoh: s-x7k9p).'),
                                Forms\Components\TextInput::make('max_responses')
                                    ->label('Batas Kuota Responden (Opsional)')
                                    ->numeric()
                                    ->minValue(1),
                                Forms\Components\DateTimePicker::make('starts_at')
                                    ->label('Waktu Mulai Dibuka'),
                                Forms\Components\DateTimePicker::make('ends_at')
                                    ->label('Waktu Ditutup'),
                            ]),

                        Forms\Components\Tabs\Tab::make('Aturan Responden & Tampilan')
                            ->icon('heroicon-o-shield-check')
                            ->columns(2)
                            ->schema([
                                Forms\Components\Toggle::make('allow_multiple_submissions')
                                    ->label('Izinkan Satu Perangkat Mengisi Lebih dari Sekali')
                                    ->helperText('Jika dimatikan, 1 perangkat/browser hanya bisa mengirim 1 kali.')
                                    ->default(false),
                                Forms\Components\Toggle::make('show_progress_bar')
                                    ->label('Tampilkan Indikator Kemajuan (Progress Bar)')
                                    ->helperText('Menampilkan persentase pengisian di bagian atas form responden.')
                                    ->default(true),
                                Forms\Components\Select::make('display_mode')
                                    ->label('Mode Tampilan Halaman Kuesioner')
                                    ->options([
                                        'all_in_one' => 'Semua Pertanyaan dalam Satu Halaman',
                                        'by_group' => 'Bertahap per Bagian / Seksi (Next / Prev)',
                                    ])
                                    ->default('all_in_one')
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul Instrumen')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('module_type')
                    ->label('Modul')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AppModule::where('code', $state)->value('name') ?? $state)
                    ->color(fn (string $state): string => AppModule::where('code', $state)->value('badge_color') ?? 'gray'),
                Tables\Columns\TextColumn::make('assessmentStandard.name')
                    ->label('Standar Penilaian')
                    ->badge()
                    ->color('info')
                    ->placeholder('Non-Skor'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'draft' => 'gray',
                        'closed' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('short_url')
                    ->label('Short URL (Klik Salin)')
                    ->copyable()
                    ->copyMessage('Short URL berhasil disalin!')
                    ->icon('heroicon-o-clipboard-document'),
                Tables\Columns\TextColumn::make('responses_count')
                    ->label('Respon')
                    ->counts('responses')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('module_type')
                    ->label('Modul')
                    ->options(fn () => AppModule::pluck('name', 'code')),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'closed' => 'Closed',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions(self::getStandardRowActions(true))
            ->bulkActions(self::getStandardBulkActions(true));
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\SurveyResource\RelationManagers\QuestionGroupsRelationManager::class,
            \App\Filament\Resources\SurveyResource\RelationManagers\QuestionsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSurveys::route('/'),
            'create' => Pages\CreateSurvey::route('/create'),
            'edit' => Pages\EditSurvey::route('/{record}/edit'),
        ];
    }
}
