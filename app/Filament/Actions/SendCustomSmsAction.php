<?php

namespace App\Filament\Actions;

use App\Jobs\SendSmsMessage;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

class SendCustomSmsAction
{
    public static function make(): Action
    {
        return Action::make('send_custom_sms')
            ->label('Send Custom SMS')
            ->icon('heroicon-o-paper-airplane')
            ->color('info')
            ->schema([
                Textarea::make('recipient_numbers')
                    ->label('Recipient Numbers')
                    ->placeholder('01712345678, 01812345678')
                    ->helperText('Separate numbers with commas, spaces, or new lines.')
                    ->required()->live(debounce: 400)->rows(4),
                Placeholder::make('recipient_count')->label('')
                    ->content(function (Get $get): string {
                        $numbers = preg_split('/[\\s,;]+/', trim((string) $get('recipient_numbers')), -1, PREG_SPLIT_NO_EMPTY) ?: [];

                        return count(array_unique($numbers)).' Numbers Detected';
                    }),
                Textarea::make('message')->label('Your Message')->placeholder('Write your message here...')
                    ->required()->maxLength(1000)->live(debounce: 400)->rows(5),
                Placeholder::make('message_length')->label('')
                    ->content(function (Get $get): string {
                        $message = (string) $get('message');
                        $length = mb_strlen($message);
                        $unicode = preg_match('/[^\\x00-\\x7F]/u', $message) === 1;
                        $singleLimit = $unicode ? 70 : 160;
                        $multiLimit = $unicode ? 67 : 153;
                        $parts = $length <= $singleLimit ? 1 : (int) ceil($length / $multiLimit);

                        return "{$parts} SMS Part · {$length} / 1000 Characters";
                    }),
            ])
            ->requiresConfirmation()
            ->modalSubmitActionLabel('Send Message Now')
            ->action(function (array $data): void {
                $rawNumbers = preg_split('/[\\s,;]+/', trim((string) ($data['recipient_numbers'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $numbers = collect($rawNumbers)->map(function (string $number): string {
                    $digits = preg_replace('/\\D+/', '', $number) ?? '';
                    if (str_starts_with($digits, '880') && strlen($digits) === 13) {
                        $digits = '0'.substr($digits, 3);
                    }

                    return $digits;
                })->unique()->values();

                if ($numbers->isEmpty() || $numbers->count() > 500) {
                    throw ValidationException::withMessages(['recipient_numbers' => 'Enter between 1 and 500 recipient numbers.']);
                }
                foreach ($numbers as $number) {
                    if (preg_match('/^01[3-9]\\d{8}$/', $number) !== 1) {
                        throw ValidationException::withMessages(['recipient_numbers' => "{$number} is not a valid Bangladesh mobile number."]);
                    }
                }

                foreach ($numbers as $number) {
                    SendSmsMessage::dispatch($number, trim((string) $data['message']));
                }
                Notification::make()->title('SMS messages queued')->body($numbers->count().' recipient(s) queued for delivery.')->success()->send();
            });
    }
}
