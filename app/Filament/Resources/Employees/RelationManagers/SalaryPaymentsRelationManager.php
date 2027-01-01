<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SalaryPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'salaryPayments';

    protected static ?string $title = 'Salary Ledger';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('transaction_date')->label('Payment Date')->date('d M Y')->sortable(),
            TextColumn::make('amount')->label('Salary Paid')->money('BDT')->sortable(),
            TextColumn::make('account.name')->label('Paid From Bank Account')->searchable(),
            TextColumn::make('reference_number')->label('Reference')->searchable(),
            TextColumn::make('description')->label('Note')->limit(60),
            TextColumn::make('creator.name')->label('Recorded By'),
        ])->defaultSort('transaction_date', 'desc');
    }
}
