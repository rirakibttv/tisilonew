<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingDepartment extends Model
{
    protected $fillable = ['name', 'slug', 'access_role_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function accessRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'access_role_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(AccountingEmployee::class, 'department_id');
    }

    protected static function booted(): void
    {
        static::saved(function (self $department): void {
            $department->employees()
                ->whereNotNull('user_id')
                ->with('user')
                ->get()
                ->each(fn (AccountingEmployee $employee) => $employee->user?->update([
                    'rbac_role_id' => $department->access_role_id,
                ]));
        });
    }
}
