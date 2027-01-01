<?php

namespace App\Filament\Widgets\CrmHr;

use App\Models\AccountingEmployee;
use App\Models\FundTransaction;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EmployeeOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $paidThisMonth = FundTransaction::query()
            ->whereNotNull('employee_id')
            ->where('direction', 'out')
            ->whereBetween('transaction_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('amount');

        return [
            Stat::make('Registered Employees', AccountingEmployee::query()->count())->description('All employees')->color('primary'),
            Stat::make('Active Employees', AccountingEmployee::query()->where('is_active', true)->count())->description('Currently active')->color('success'),
            Stat::make('Salary Paid This Month', '৳'.number_format((float) $paidThisMonth, 2))->description('Recorded salary payments')->color('warning'),
        ];
    }

    protected function getColumns(): int
    {
        return 3;
    }
}
