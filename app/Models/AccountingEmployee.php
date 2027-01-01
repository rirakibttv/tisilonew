<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingEmployee extends Model
{
    protected $fillable = [
        'name', 'designation', 'phone', 'email', 'address', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(FundTransaction::class, 'employee_id')
            ->where('direction', 'out');
    }

    public function getTotalSalaryPaidAttribute(): float
    {
        return (float) $this->salaryPayments()->sum('amount');
    }
}
