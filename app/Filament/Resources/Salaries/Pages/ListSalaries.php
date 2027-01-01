<?php

namespace App\Filament\Resources\Salaries\Pages;

use App\Filament\Resources\Salaries\SalaryResource;
use App\Models\AccountingEmployee;
use App\Support\SalaryCalculator;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSalaries extends ListRecords
{
    protected static string $resource = SalaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calculate_single')
                ->label('Calculate Single')->icon('heroicon-o-plus')->color('gray')
                ->schema([
                    Select::make('employee_id')
                        ->label('Select Employee')->options(fn (): array => AccountingEmployee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->preload()->required(),
                    DatePicker::make('salary_month')->label('Salary Month')->displayFormat('F Y')->default(now()->startOfMonth())->native(false)->required(),
                ])
                ->action(function (array $data, SalaryCalculator $calculator): void {
                    $employee = AccountingEmployee::query()->findOrFail($data['employee_id']);
                    $salary = $calculator->calculate($employee, CarbonImmutable::parse($data['salary_month']));
                    Notification::make()->title('Salary calculated')->body($employee->name.' · '.$salary->salary_month->format('F Y'))->success()->send();
                }),
            Action::make('bulk_calculate')
                ->label('Bulk Calculate')->icon('heroicon-o-bolt')->color('primary')
                ->schema([
                    Placeholder::make('notice')->label('')->content('This calculates salary for all active employees for the selected month.'),
                    DatePicker::make('salary_month')->label('Select Month')->displayFormat('F Y')->default(now()->startOfMonth())->native(false)->required(),
                ])
                ->requiresConfirmation()
                ->action(function (array $data, SalaryCalculator $calculator): void {
                    $month = CarbonImmutable::parse($data['salary_month']);
                    $employees = AccountingEmployee::query()->where('is_active', true)->orderBy('id')->get();
                    $calculated = 0;
                    $skipped = 0;
                    foreach ($employees as $employee) {
                        $alreadyPaid = $employee->salaryRecords()->whereDate('salary_month', $month->startOfMonth()->toDateString())->where('status', 'paid')->exists();
                        if ($alreadyPaid) {
                            $skipped++;
                            continue;
                        }
                        $calculator->calculate($employee, $month);
                        $calculated++;
                    }
                    Notification::make()->title('Bulk salary calculation complete')
                        ->body("Calculated: {$calculated}; already paid and skipped: {$skipped}.")
                        ->success()->send();
                }),
        ];
    }
}
