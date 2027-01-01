<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Widgets\CrmHr\EmployeeOverview;
use App\Models\AccountingEmployee;
use Filament\Schemas\Schema;
use App\Models\FundAccount;
use App\Models\FundTransaction;
use App\Support\AccountingCsvExporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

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
