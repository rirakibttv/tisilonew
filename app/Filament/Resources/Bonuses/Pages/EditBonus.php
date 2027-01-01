<?php

namespace App\Filament\Resources\Bonuses\Pages;

use App\Filament\Resources\Bonuses\BonusResource;
use App\Models\AccountingSalary;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditBonus extends EditRecord
{
    protected static string $resource = BonusResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($data['applicable_month'] ?? null) && AccountingSalary::query()
            ->where('employee_id', $data['employee_id'])
            ->whereDate('salary_month', \Carbon\CarbonImmutable::parse($data['applicable_month'])->startOfMonth()->toDateString())
            ->where('status', 'paid')->exists()) {
            throw ValidationException::withMessages(['applicable_month' => 'Salary for this month has already been paid.']);
        }

        $data['applicable_month'] = filled($data['applicable_month'] ?? null)
            ? \Carbon\CarbonImmutable::parse($data['applicable_month'])->startOfMonth()->toDateString()
            : null;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
