<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class EmployeeLogin extends Login
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('identity')
            ->label('Email or phone number')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $identity = trim((string) ($data['identity'] ?? ''));
        $key = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        return [$key => $identity, 'password' => $data['password']];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.identity' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
