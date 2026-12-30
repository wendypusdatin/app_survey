<?php

namespace App\Filament\Pages\Frontpage;

use App\Models\FrontpageSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageBrandingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationGroup = 'Pengaturan Tampilan';
    protected static ?string $navigationLabel = 'Branding, Logo & Favicon';
    protected static ?string $title = 'Pengaturan Branding, Logo & Favicon';
    protected static ?int $navigationSort = 1;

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
                Forms\Components\Section::make('Identitas Portal & Skema Warna')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('site_title')
                            ->label('Judul Portal Website')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('site_subtitle')
                            ->label('Subjudul / Tagline Portal')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('logo_path')
                            ->label('Upload Logo Utama (PNG/JPG/WEBP)')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->maxSize(2048),
                        Forms\Components\FileUpload::make('favicon_path')
                            ->label('Upload Favicon Tab Browser (PNG/ICO)')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->maxSize(1024),
                        Forms\Components\ColorPicker::make('primary_color')
                            ->label('Warna Utama (Default: Teal Sejuk)')
                            ->default('#0f766e')
                            ->required(),
                        Forms\Components\ColorPicker::make('secondary_color')
                            ->label('Warna Aksen (Default: Ocean Blue)')
                            ->default('#0369a1')
                            ->required(),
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
            ->title('Pengaturan Branding berhasil disimpan')
            ->success()
            ->send();
    }
}
