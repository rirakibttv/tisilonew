<?php

namespace App\Filament\Resources\Investors\Pages;

use App\Filament\Resources\Investors\InvestorResource;
use App\Models\AccountingInvestor;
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

class ListInvestors extends ListRecords
{
    protected static string $resource = InvestorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('add_fund')
                ->label('Add Fund')
                ->icon('heroicon-o-plus')
                ->color('success')
                ->schema([
                    Select::make('investor_id')
                        ->label('Investor')
                        ->options(fn (): array => AccountingInvestor::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->required(),
                    Select::make('fund_account_id')
                        ->label('Bank Account')
                        ->options(fn (): array => FundAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->required(),
                    TextInput::make('amount')->numeric()->minValue(0.01)->required()->prefix('৳'),
                    DatePicker::make('transaction_date')->required()->default(now()),
                    Textarea::make('description')->label('Note')->rows(2)->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    FundTransaction::query()->create([
                        ...$data,
                        'direction' => 'in',
                        'created_by' => auth()->id(),
                    ]);

                    Notification::make()->title('Investor fund added')->success()->send();
                }),
            Action::make('export_investor_funds')
                ->label('Export Report')
                ->icon('heroicon-o-arrow-down-tray')
                ->schema([
                    DatePicker::make('from')->label('From Date'),
                    DatePicker::make('to')->label('To Date')->afterOrEqual('from'),
                ])
                ->action(function (array $data) {
                    $query = FundTransaction::query()
                        ->with(['account', 'investor'])
                        ->whereNotNull('investor_id')
                        ->where('direction', 'in')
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
                        $transaction->investor?->name,
                        $transaction->account?->name,
                        $transaction->amount,
                        $transaction->reference_number,
                        $transaction->description,
                    ]);

                    return AccountingCsvExporter::download('investor-funds.csv', ['#', 'Date', 'Investor', 'Bank Account', 'Amount (BDT)', 'Reference', 'Note'], $rows);
                }),
        ];
    }
}
