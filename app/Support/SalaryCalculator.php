<?php

namespace App\Support;

use App\Models\AccountingEmployee;
use App\Models\AccountingBonus;
use App\Models\AccountingSalary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalaryCalculator
{
    public function calculate(AccountingEmployee $employee, CarbonImmutable $month): AccountingSalary
    {
        return DB::transaction(function () use ($employee, $month): AccountingSalary {
            $salaryMonth = $month->startOfMonth();
            $existing = AccountingSalary::query()
                ->where('employee_id', $employee->id)
                ->whereDate('salary_month', $salaryMonth->toDateString())
                ->lockForUpdate()
                ->first();

            if ($existing?->status === 'paid') {
                throw ValidationException::withMessages(['salary' => "{$employee->name}'s salary for this month has already been paid."]);
            }

            $counts = $employee->attendances()
                ->whereBetween('attendance_date', [$salaryMonth->toDateString(), $salaryMonth->endOfMonth()->toDateString()])
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $daysInMonth = $salaryMonth->daysInMonth;
            $holidays = (int) ($counts['holiday'] ?? 0);
            $present = (int) ($counts['present'] ?? 0) + (int) ($counts['late'] ?? 0);
            $absent = (int) ($counts['absent'] ?? 0);
            $halfDays = (int) ($counts['half_day'] ?? 0);
            $gross = (float) ($employee->basic_salary ?? 0);
            $dailyRate = $daysInMonth > 0 ? $gross / $daysInMonth : 0;
            $deductions = min($gross, round($dailyRate * ($absent + ($halfDays * 0.5)), 2));
            $bonuses = (float) AccountingBonus::query()
                ->where('employee_id', $employee->id)
                ->whereDate('applicable_month', $salaryMonth->toDateString())
                ->where('status', 'awarded')
                ->sum('amount');

            return AccountingSalary::query()->updateOrCreate(
                ['employee_id' => $employee->id, 'salary_month' => $salaryMonth->toDateString()],
                [
                    'working_days' => max(0, $daysInMonth - $holidays),
                    'present_days' => $present,
                    'absent_days' => $absent,
                    'half_days' => $halfDays,
                    'holiday_days' => $holidays,
                    'gross_salary' => $gross,
                    'deductions' => $deductions,
                    'bonuses' => $bonuses,
                    'net_payable' => max(0, round($gross - $deductions + $bonuses, 2)),
                    'status' => 'calculated',
                    'calculated_by' => auth()->id(),
                ],
            );
        });
    }
}
