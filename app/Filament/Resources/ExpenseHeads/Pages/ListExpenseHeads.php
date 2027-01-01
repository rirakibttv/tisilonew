<?php

namespace App\Filament\Resources\ExpenseHeads\Pages;

use App\Filament\Resources\ExpenseHeads\ExpenseHeadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExpenseHeads extends ListRecords
{
    protected static string $resource = ExpenseHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add Main Expense Head')];
    }
}
