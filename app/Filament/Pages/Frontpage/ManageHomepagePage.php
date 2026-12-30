<?php

namespace App\Filament\Pages\Frontpage;

use App\Models\FrontpageSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageHomepagePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationGroup = 'Pengaturan Tampilan';
    protected static ?string $navigationLabel = 'Konten & Layout Homepage';
    protected static ?string $title = 'Pengaturan Konten & Layout Halaman Utama';
    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.frontpage.settings-form';

    public ?array $data = [];

    public function mount(): void
    {
        $setting = FrontpageSetting::current();
        $this->form->fill($setting->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Banner Utama & Tata Letak Katalog')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('hero_badge')
                            ->label('Lencana Atas Banner (Badge)')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('items_per_category')
                            ->label('Maksimal Kartu Tampil per Kategori')
                            ->numeric()
                            ->minValue(2)
                            ->maxValue(20)
                            ->default(6)
                            ->required(),
                        Forms\Components\TextInput::make('hero_title')
                            ->label('Judul Utama Banner')
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('hero_description')
                            ->label('Deskripsi Pengantar Banner')
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('show_short_code_box')
                            ->label('Tampilkan Kotak Input Short Code (Akses Private)')
                            ->default(true),
                        Forms\Components\Toggle::make('show_statistics_counter')
                            ->label('Tampilkan Counter Statistik Ringkas')
                            ->default(true),
                    ]),

                Forms\Components\Section::make('Kartu Informasi Keunggulan Portal')
                    ->schema([
                        Forms\Components\Repeater::make('info_cards')
                            ->label('Daftar Kartu Informasi')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Judul Kartu')
                                    ->required(),
                                Forms\Components\Textarea::make('description')
                                    ->label('Isi Keterangan')
                                    ->rows(2)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->maxItems(4),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $setting = FrontpageSetting::first();

        if ($setting) {
            $setting->update($state);
        } else {
            FrontpageSetting::create($state);
        }

        Notification::make()
            ->title('Pengaturan Konten Homepage berhasil disimpan')
            ->success()
            ->send();
    }
}
