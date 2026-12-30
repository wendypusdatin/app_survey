<?php

namespace App\Filament\Pages\Frontpage;

use App\Models\FrontpageSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageHeaderPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-bars-3';
    protected static ?string $navigationGroup = 'Pengaturan Tampilan';
    protected static ?string $navigationLabel = 'Header & Navigasi';
    protected static ?string $title = 'Pengaturan Header & Menu Navigasi';
    protected static ?int $navigationSort = 2;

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
                Forms\Components\Section::make('Konfigurasi Header & Tautan Menu')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Toggle::make('sticky_header')
                            ->label('Aktifkan Sticky Header (Menempel saat di-scroll)')
                            ->default(true),
                        Forms\Components\Toggle::make('show_login_button')
                            ->label('Tampilkan Tombol Login Operator/Admin di Header')
                            ->default(true),
                        Forms\Components\Repeater::make('header_menus')
                            ->label('Daftar Menu Navigasi Header')
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Nama Menu')
                                    ->required(),
                                Forms\Components\TextInput::make('url')
                                    ->label('Link URL / Anchor (#katalog, /admin, dll)')
                                    ->required(),
                            ])
                            ->columns(2)
                            ->maxItems(6)
                            ->columnSpanFull(),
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
            ->title('Pengaturan Header & Navigasi berhasil disimpan')
            ->success()
            ->send();
    }
}
