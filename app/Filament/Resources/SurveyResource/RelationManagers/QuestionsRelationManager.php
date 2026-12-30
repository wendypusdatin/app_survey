<?php

namespace App\Filament\Resources\SurveyResource\RelationManagers;

use App\Models\AppModule;
use App\Models\Question;
use App\Models\QuestionType;
use App\Models\ReusableLabel;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';
    protected static ?string $title = 'Daftar Pertanyaan';
    protected static ?string $modelLabel = 'Pertanyaan';

    protected function usesScoring(): bool
    {
        $survey = $this->getOwnerRecord();
        return (bool) AppModule::where('code', $survey->module_type)->value('use_assessment_standard')
            || ! empty($survey->assessment_standard_id);
    }

    public function form(Form $form): Form
    {
        $hasScoring = $this->usesScoring();

        return $form
            ->schema([
                Forms\Components\Section::make('1. Jenis Pertanyaan (Pilih Kategori lalu Sub-Tipe)')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('category_filter')
                            ->label('Kategori Utama (5 Jenis)')
                            ->options(fn () => QuestionType::where('is_active', true)
                                ->orderBy('category_order')
                                ->pluck('category_name', 'category_code')
                                ->unique())
                            ->default('single_choice')
                            ->afterStateHydrated(function (Forms\Set $set, ?Question $record) {
                                if ($record && $record->question_type_id) {
                                    $cat = QuestionType::where('id', $record->question_type_id)->value('category_code');
                                    if ($cat) {
                                        $set('category_filter', $cat);
                                    }
                                }
                            })
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                $first = QuestionType::where('category_code', $state)->orderBy('sort_order')->first();
                                if ($first) {
                                    $set('question_type_id', $first->id);
                                    $set('question_type', $first->code);
                                }
                            }),
                        Forms\Components\Select::make('question_type_id')
                            ->label('Sub-Tipe Pertanyaan (28 Tipe)')
                            ->options(function (Forms\Get $get) {
                                $cat = $get('category_filter') ?: 'single_choice';
                                return QuestionType::where('is_active', true)
                                    ->where('category_code', $cat)
                                    ->orderBy('sort_order')
                                    ->pluck('name', 'id');
                            })
                            ->default(fn () => QuestionType::orderBy('category_order')->orderBy('sort_order')->value('id'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, $state) {
                                $code = QuestionType::where('id', $state)->value('code');
                                if ($code) {
                                    $set('question_type', $code);
                                }
                            }),
                        Forms\Components\Hidden::make('question_type')
                            ->default('single_radio'),
                        Forms\Components\Placeholder::make('type_description')
                            ->label('Fungsi & Kegunaan Sub-Tipe Ini')
                            ->columnSpanFull()
                            ->content(function (Forms\Get $get) {
                                $qt = QuestionType::find($get('question_type_id'));
                                if (! $qt) {
                                    return '-';
                                }
                                return new HtmlString(
                                    '<div style="padding:10px 14px; border-radius:8px; background:#f0fdfa; border:1px solid #99f6e4; color:#115e59; font-size:13px;">'
                                    . '<strong>' . e($qt->name) . '</strong>: ' . e($qt->description)
                                    . '</div>'
                                );
                            }),
                    ]),

                Forms\Components\Section::make('2. Isi Pertanyaan & Bagian')
                    ->columns(4)
                    ->schema([
                        Forms\Components\Select::make('question_group_id')
                            ->label('Bagian / Seksi')
                            ->options(fn () => $this->getOwnerRecord()->questionGroups()->pluck('title', 'id'))
                            ->searchable()
                            ->preload()
                            ->columnSpan(3),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(fn () => ($this->getOwnerRecord()->questions()->max('sort_order') ?? 0) + 1)
                            ->required(),
                        Forms\Components\Textarea::make('question_text')
                            ->label('Teks Pertanyaan / Instruksi')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('help_text')
                            ->label('Petunjuk Pengisian (Opsional)')
                            ->columnSpan($hasScoring ? 2 : 3),
                        Forms\Components\TextInput::make('weight')
                            ->label('Bobot Nilai')
                            ->numeric()
                            ->default(1.0)
                            ->visible($hasScoring),
                        Forms\Components\Toggle::make('is_required')
                            ->label('Wajib Diisi')
                            ->default(true)
                            ->inline(false),
                    ]),
                Forms\Components\Section::make('3. Konfigurasi Pilihan Jawaban / Matriks / Masker')
                    ->visible(function (Forms\Get $get) {
                        $caps = QuestionType::find($get('question_type_id'))?->builder_capabilities ?? [];
                        return ! empty($caps['options']) || ! empty($caps['matrix_rows']) || ! empty($caps['matrix_columns']) || ! empty($caps['mask']);
                    })
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->label('Daftar Pilihan Jawaban')
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['options']))
                            ->columns($hasScoring ? 3 : 2)
                            ->defaultItems(2)
                            ->hintActions([
                                Forms\Components\Actions\Action::make('quick_add_options')
                                    ->label('Input Cepat (Enter)')
                                    ->icon('heroicon-o-bolt')
                                    ->color('warning')
                                    ->form([
                                        Forms\Components\Radio::make('mode')
                                            ->label('Mode Pengisian')
                                            ->options([
                                                'replace' => 'Ganti semua daftar pilihan saat ini',
                                                'append' => 'Tambahkan ke bawah pilihan yang sudah ada',
                                            ])
                                            ->default('replace')
                                            ->required(),
                                        Forms\Components\Textarea::make('bulk_lines')
                                            ->label('Daftar Pilihan (1 Baris = 1 Pilihan)')
                                            ->placeholder("Sangat Setuju\nSetuju\nNetral\nTidak Setuju")
                                            ->rows(6)
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Forms\Get $get, Forms\Set $set) {
                                        $existing = $data['mode'] === 'append' ? array_values($get('options') ?? []) : [];
                                        $lines = preg_split('/\r\n|\r|\n/', trim($data['bulk_lines']));
                                        $startIndex = count($existing) + 1;
                                        foreach ($lines as $i => $line) {
                                            $line = trim($line);
                                            if ($line === '') {
                                                continue;
                                            }
                                            $parts = explode(';', $line);
                                            $num = $startIndex + $i;
                                            if (count($parts) >= 2) {
                                                $existing[] = [
                                                    'value' => trim($parts[0]),
                                                    'label' => trim($parts[1]),
                                                    'score' => isset($parts[2]) ? (float) trim($parts[2]) : $num,
                                                ];
                                            } else {
                                                $existing[] = ['value' => 'OPT' . $num, 'label' => $line, 'score' => $num];
                                            }
                                        }
                                        $set('options', $existing);
                                        Notification::make()->title(count($existing) . ' pilihan diterapkan')->success()->send();
                                    }),
                                Forms\Components\Actions\Action::make('load_label_options')
                                    ->label('Muat dari Label')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->color('info')
                                    ->form([
                                        Forms\Components\Select::make('label_id')
                                            ->label('Pilih Paket Label')
                                            ->options(fn () => ReusableLabel::where('is_active', true)->pluck('name', 'id'))
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Forms\Set $set) {
                                        $label = ReusableLabel::find($data['label_id']);
                                        if ($label && is_array($label->items)) {
                                            $set('options', $label->items);
                                        }
                                    }),
                                Forms\Components\Actions\Action::make('save_as_label_options')
                                    ->label('Simpan sebagai Label')
                                    ->icon('heroicon-o-bookmark')
                                    ->color('success')
                                    ->form([
                                        Forms\Components\TextInput::make('new_label_name')
                                            ->label('Nama Paket Label Baru')
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Forms\Get $get) {
                                        ReusableLabel::create([
                                            'name' => $data['new_label_name'],
                                            'category' => 'Pilihan Jawaban',
                                            'items' => array_values($get('options') ?? []),
                                            'is_active' => true,
                                        ]);
                                        Notification::make()->title('Disimpan ke Master Label')->success()->send();
                                    }),
                            ])
                            ->schema([
                                Forms\Components\TextInput::make('value')->label('Kode')->required(),
                                Forms\Components\TextInput::make('label')->label('Teks Pilihan')->required(),
                                Forms\Components\TextInput::make('score')->label('Skor')->numeric()->default(1)->visible($hasScoring),
                            ]),
                        Forms\Components\Repeater::make('matrix_rows')
                            ->label('Daftar Baris / Sub-Pertanyaan')
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['matrix_rows']))
                            ->columns(2)
                            ->defaultItems(2)
                            ->hintActions([
                                Forms\Components\Actions\Action::make('quick_add_rows')
                                    ->label('Input Cepat Baris (Enter)')
                                    ->icon('heroicon-o-bolt')
                                    ->color('warning')
                                    ->form([
                                        Forms\Components\Textarea::make('bulk_rows')
                                            ->label('Daftar Indikator / Baris (1 Baris = 1 Pertanyaan)')
                                            ->rows(5)
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Forms\Set $set) {
                                        $lines = preg_split('/\r\n|\r|\n/', trim($data['bulk_rows']));
                                        $rows = [];
                                        foreach ($lines as $i => $line) {
                                            if (trim($line) !== '') {
                                                $rows[] = ['code' => 'R' . ($i + 1), 'label' => trim($line)];
                                            }
                                        }
                                        $set('matrix_rows', $rows);
                                    }),
                            ])
                            ->schema([
                                Forms\Components\TextInput::make('code')->label('Kode Baris')->required(),
                                Forms\Components\TextInput::make('label')->label('Teks Indikator / Baris')->required(),
                            ]),

                        Forms\Components\TextInput::make('scale_1_label')
                            ->label('Judul Skala 1')
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['dual_scale'])),

                        Forms\Components\Repeater::make('matrix_columns')
                            ->label('Daftar Kolom Skala 1 (Tanpa Kolom No Answer)')
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['matrix_columns']))
                            ->columns($hasScoring ? 3 : 2)
                            ->defaultItems(3)
                            ->hintActions([
                                Forms\Components\Actions\Action::make('load_label_matrix1')
                                    ->label('Muat dari Label')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->color('info')
                                    ->form([
                                        Forms\Components\Select::make('label_id')
                                            ->label('Pilih Paket Label')
                                            ->options(fn () => ReusableLabel::where('is_active', true)->pluck('name', 'id'))
                                            ->required(),
                                    ])
                                    ->action(function (array $data, Forms\Set $set) {
                                        $label = ReusableLabel::find($data['label_id']);
                                        if ($label && is_array($label->items)) {
                                            $set('matrix_columns', $label->items);
                                        }
                                    }),
                            ])
                            ->schema([
                                Forms\Components\TextInput::make('value')->label('Nilai')->required(),
                                Forms\Components\TextInput::make('label')->label('Label Kolom')->required(),
                                Forms\Components\TextInput::make('score')->label('Skor')->numeric()->default(1)->visible($hasScoring),
                            ]),

                        Forms\Components\TextInput::make('scale_2_label')
                            ->label('Judul Skala 2')
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['dual_scale'])),

                        Forms\Components\Repeater::make('matrix_columns_secondary')
                            ->label('Daftar Kolom Skala 2 (Khusus Dual Scale)')
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['dual_scale']))
                            ->columns($hasScoring ? 3 : 2)
                            ->defaultItems(3)
                            ->schema([
                                Forms\Components\TextInput::make('value')->label('Nilai')->required(),
                                Forms\Components\TextInput::make('label')->label('Label Kolom')->required(),
                                Forms\Components\TextInput::make('score')->label('Skor')->numeric()->default(1)->visible($hasScoring),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->visible(fn (Forms\Get $get) => ! empty(QuestionType::find($get('question_type_id'))?->builder_capabilities['mask']))
                            ->schema([
                                Forms\Components\TextInput::make('mask_pattern')->label('Pola Masker (9=angka, a=huruf)')->placeholder('9999-9999-9999'),
                                Forms\Components\TextInput::make('mask_placeholder')->label('Contoh Tampilan')->placeholder('0812-3456-7890'),
                            ]),
                    ]),
            ]);
    }
    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('group.title')->label('Bagian')->badge()->color('gray')->placeholder('-'),
                Tables\Columns\TextColumn::make('question_text')->label('Teks Pertanyaan')->wrap()->searchable(),
                Tables\Columns\TextColumn::make('typeDefinition.category_name')->label('Kategori')->badge()->color('info'),
                Tables\Columns\TextColumn::make('typeDefinition.name')->label('Sub-Tipe')->badge()->color('success'),
                Tables\Columns\TextColumn::make('condition_rules')
                    ->label('Syarat Tampil')
                    ->formatStateUsing(function ($state) {
                        if (empty($state) || ! is_array($state)) {
                            return 'Selalu Tampil';
                        }
                        $srcCode = array_key_first($state);
                        $srcQ = $this->getOwnerRecord()->questions()->where('code', $srcCode)->first();
                        $labelSrc = $srcQ ? '#' . $srcQ->sort_order : $srcCode;
                        return "Muncul jika {$labelSrc} = {$state[$srcCode]}";
                    })
                    ->badge()
                    ->color(fn ($state) => empty($state) ? 'gray' : 'warning'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Pertanyaan'),
            ])
            ->actions([
                Tables\Actions\Action::make('configure_branching')
                    ->label('Atur Lompat')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('warning')
                    ->visible(fn (Question $record) => count($record->getEffectiveOptions()) > 0)
                    ->modalHeading(fn (Question $record) => 'Atur Alur Lompat dari Pertanyaan #' . $record->sort_order)
                    ->form(function (Question $record) {
                        $otherQuestions = $this->getOwnerRecord()->questions()
                            ->where('id', '!=', $record->id)
                            ->orderBy('sort_order')
                            ->get()
                            ->mapWithKeys(fn (Question $q) => [$q->id => '#' . $q->sort_order . ' - ' . Str::limit($q->question_text, 60)]);

                        $fields = [];
                        foreach ($record->getEffectiveOptions() as $opt) {
                            $val = (string) ($opt['value'] ?? '');
                            $lbl = (string) ($opt['label'] ?? $val);
                            $existingTargetId = $this->getOwnerRecord()->questions()
                                ->where('condition_rules->' . $record->code, $val)
                                ->value('id');

                            $fields[] = Forms\Components\Select::make('jump_' . md5($val))
                                ->label("Jika memilih: \"{$lbl}\" ➔ Tampilkan:")
                                ->options($otherQuestions)
                                ->placeholder('Lanjut berurutan (tanpa lompat)')
                                ->default($existingTargetId);
                        }
                        return $fields;
                    })
                    ->action(function (Question $record, array $data) {
                        $this->getOwnerRecord()->questions()->get()->each(function (Question $q) use ($record) {
                            $rules = $q->condition_rules ?? [];
                            if (isset($rules[$record->code])) {
                                unset($rules[$record->code]);
                                $q->update(['condition_rules' => empty($rules) ? null : $rules]);
                            }
                        });

                        foreach ($record->getEffectiveOptions() as $opt) {
                            $val = (string) ($opt['value'] ?? '');
                            $targetId = $data['jump_' . md5($val)] ?? null;
                            if ($targetId && ($targetQ = Question::find($targetId))) {
                                $rules = $targetQ->condition_rules ?? [];
                                $rules[$record->code] = $val;
                                $targetQ->update(['condition_rules' => $rules]);
                            }
                        }

                        Notification::make()->title('Alur lompat Pertanyaan #' . $record->sort_order . ' diperbarui')->success()->send();
                    }),
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\DeleteAction::make()->label('Hapus'),
            ]);
    }
}
