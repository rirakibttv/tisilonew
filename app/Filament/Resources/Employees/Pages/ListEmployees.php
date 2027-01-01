<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Widgets\CrmHr\EmployeeOverview;
use App\Models\AccountingEmployee;
use Filament\Schemas\Schema;
use App\Models\FundAccount;
use App\Models\FundTransaction;
use App\Support\AccountingCsvExporter;
use App\Jobs\SendSmsMessage;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\ValidationException;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderWidgets(): array
    {
        return [EmployeeOverview::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('new_employee')
                ->label('New Employee')
                ->icon('heroicon-o-plus-circle')
                ->schema(fn (Schema $schema): array => EmployeeResource::form($schema->model(AccountingEmployee::class))->getComponents())
                ->action(fn (array $data): AccountingEmployee => EmployeeResource::createEmployeeAndLoginAccount($data))
                ->successNotificationTitle('Employee created'),
            Action::make('send_custom_sms')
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
                }),
            Action::make('salary_payment')
                ->label('Salary Payment')
                ->icon('heroicon-o-banknotes')
                ->color('warning')
                ->schema([
                    Select::make('employee_id')
                        ->label('Employee')
                        ->options(fn (): array => AccountingEmployee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->required(),
                    Select::make('fund_account_id')
                        ->label('Paid From Bank Account')
                        ->options(fn (): array => FundAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->required(),
                    TextInput::make('amount')->label('Salary Amount')->numeric()->minValue(0.01)->required()->prefix('৳'),
                    DatePicker::make('transaction_date')->label('Payment Date')->required()->default(now()),
                    TextInput::make('reference_number')->label('Reference')->maxLength(120),
                    Textarea::make('description')->label('Note')->rows(2)->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    FundTransaction::query()->create([
                        ...$data,
                        'direction' => 'out',
                        'created_by' => auth()->id(),
                    ]);

                    Notification::make()->title('Salary payment recorded')->success()->send();
                }),
            Action::make('export_salary_payments')
                ->label('Export Salary Payments')
                ->icon('heroicon-o-arrow-down-tray')
                ->schema([
                    DatePicker::make('from')->label('From Date'),
                    DatePicker::make('to')->label('To Date')->afterOrEqual('from'),
                ])
                ->action(function (array $data) {
                    $query = FundTransaction::query()
                        ->with(['account', 'employee'])
                        ->whereNotNull('employee_id')
                        ->where('direction', 'out')
                        ->orderBy('transaction_date');

                    if ($data['from'] ?? null) {
                        $query->whereDate('transaction_date', '>=', $data['from']);
                    }
                    if ($data['to'] ?? null) {
                        $query->whereDate('transaction_date', '<=', $data['to']);
                    }

                    $rows = $query->cursor()->map(fn (FundTransaction $transaction): array => [
                        $transaction->id,
                        $transaction->transaction_date->toDateTimeString(),
                        $transaction->employee?->name,
                        $transaction->account?->name,
                        $transaction->amount,
                        $transaction->reference_number,
                        $transaction->description,
                    ]);

                    return AccountingCsvExporter::download('salary-payments.csv', ['#', 'Date', 'Employee', 'Bank Account', 'Amount (BDT)', 'Reference', 'Note'], $rows);
                }),
        ];
    }
}
