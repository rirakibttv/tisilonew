<?php

namespace App\Filament\Resources\ExpenseHeads\Pages;

use App\Filament\Resources\ExpenseHeads\ExpenseHeadResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditExpenseHead extends EditRecord
{
    protected static string $resource = ExpenseHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn (): bool => ExpenseHeadResource::canDelete($this->record))];
    }
}
