<?php

namespace App\Filament\Resources\Bonuses\Pages;

use App\Filament\Resources\Bonuses\BonusResource;
use App\Models\AccountingSalary;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateBonus extends CreateRecord
{
    protected static string $resource = BonusResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (filled($data['applicable_month'] ?? null) && AccountingSalary::query()
            ->where('employee_id', $data['employee_id'])
            ->whereDate('salary_month', \Carbon\CarbonImmutable::parse($data['applicable_month'])->startOfMonth()->toDateString())
            ->where('status', 'paid')->exists()) {
            throw ValidationException::withMessages(['applicable_month' => 'Salary for this month has already been paid. Please record this as a separate, non-salary bonus.']);
        }

        $data['applicable_month'] = filled($data['applicable_month'] ?? null)
            ? \Carbon\CarbonImmutable::parse($data['applicable_month'])->startOfMonth()->toDateString()
            : null;
        $data['status'] = 'awarded';
        $data['created_by'] = auth()->id();

        return $data;
    }
}
