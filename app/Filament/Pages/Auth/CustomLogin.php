<?php

namespace App\Filament\Pages\Auth;

use Closure;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Form;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Validation\ValidationException;

class CustomLogin extends BaseLogin
{
    protected static string $view = 'filament.pages.auth.custom-login';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                ViewField::make('captcha_image')
                    ->view('filament.pages.auth.captcha-box'),
                TextInput::make('captcha')
                    ->label('Kode Keamanan (Captcha)')
                    ->placeholder('Masukkan karakter di atas')
                    ->required()
                    ->rules([
                        'required',
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail) {
                            $expected = session('custom_captcha_code');
                            if (!$expected || strtolower(trim((string) $value)) !== $expected) {
                                $fail('Kode Captcha tidak sesuai, silakan coba lagi.');
                            }
                        },
                    ]),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            throw ValidationException::withMessages([
                'data.email' => "Terlalu banyak percobaan login. Coba lagi dalam {$exception->secondsUntilAvailable} detik.",
            ]);
        }

        $response = parent::authenticate();
        session()->forget('custom_captcha_code');

        return $response;
    }
}
