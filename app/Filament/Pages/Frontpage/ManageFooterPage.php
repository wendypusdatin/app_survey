<?php

namespace App\Filament\Pages\Frontpage;

use App\Models\FrontpageSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageFooterPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Pengaturan Tampilan';
    protected static ?string $navigationLabel = 'Footer & Kontak';
    protected static ?string $title = 'Pengaturan Footer & Informasi Kontak';
    protected static ?int $navigationSort = 4;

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
                Forms\Components\Section::make('Informasi Footer, Kontak & Tautan Cepat')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Textarea::make('footer_about')
                            ->label('Deskripsi Singkat Instansi di Footer')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('contact_email')
                            ->label('Email Kontak Bantuan')
                            ->email(),
                        Forms\Components\TextInput::make('contact_phone')
                            ->label('Nomor Telepon / WhatsApp'),
                        Forms\Components\TextInput::make('service_hours')
                            ->label('Jam Layanan / Operasional'),
                        Forms\Components\TextInput::make('contact_address')
                            ->label('Alamat Kantor / Instansi'),
                        Forms\Components\Repeater::make('footer_links')
                            ->label('Tautan Cepat (Quick Links) di Footer')
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Teks Tautan')
                                    ->required(),
                                Forms\Components\TextInput::make('url')
                                    ->label('Alamat URL')
                                    ->required(),
                            ])
                            ->columns(2)
                            ->maxItems(6)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('footer_text')
                            ->label('Teks Hak Cipta (Copyright)')
                            ->rows(2)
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
            ->title('Pengaturan Footer & Kontak berhasil disimpan')
            ->success()
            ->send();
    }
}
