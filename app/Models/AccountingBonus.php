<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingBonus extends Model
{
    protected $fillable = [
        'employee_id', 'bonus_type', 'amount', 'applicable_month', 'reason', 'private_notes', 'status',
        'created_by', 'paid_by', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'applicable_month' => 'date', 'paid_at' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(AccountingEmployee::class, 'employee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
