<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingEmployee extends Model
{
    protected $fillable = [
        'user_id', 'department_id', 'joining_date', 'basic_salary', 'nid_number', 'bank_name', 'bank_account_no',
        'name', 'designation', 'phone', 'email', 'address', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'joining_date' => 'date',
            'basic_salary' => 'decimal:2',
        ];
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(FundTransaction::class, 'employee_id')
            ->where('direction', 'out');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(AccountingAttendance::class, 'employee_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(AccountingLeave::class, 'employee_id');
    }

    public function salaryRecords(): HasMany
    {
        return $this->hasMany(AccountingSalary::class, 'employee_id');
    }

    public function bonuses(): HasMany
    {
        return $this->hasMany(AccountingBonus::class, 'employee_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(AccountingDepartment::class, 'department_id');
    }

    public function uploadedProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by_employee_id');
    }

    public function getTotalSalaryPaidAttribute(): float
    {
        return (float) $this->salaryPayments()->sum('amount');
    }
}
