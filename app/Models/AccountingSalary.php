<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingSalary extends Model
{
    protected $fillable = [
        'employee_id', 'salary_month', 'working_days', 'present_days', 'absent_days', 'half_days', 'holiday_days',
        'gross_salary', 'deductions', 'bonuses', 'net_payable', 'status', 'calculated_by', 'paid_by', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'salary_month' => 'date',
            'gross_salary' => 'decimal:2',
            'deductions' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'net_payable' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(AccountingEmployee::class, 'employee_id');
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
