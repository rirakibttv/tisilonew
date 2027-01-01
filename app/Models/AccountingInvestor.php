<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingInvestor extends Model
{
    protected $fillable = [
        'name', 'contact_person', 'phone', 'email', 'address', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function fundTransactions(): HasMany
    {
        return $this->hasMany(FundTransaction::class, 'investor_id');
    }

    public function getTotalInvestedAttribute(): float
    {
        return (float) $this->fundTransactions()->where('direction', 'in')->sum('amount');
    }
}
