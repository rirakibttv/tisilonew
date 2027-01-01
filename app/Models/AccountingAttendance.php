<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingAttendance extends Model
{
    protected $fillable = [
        'employee_id', 'attendance_date', 'check_in', 'check_out', 'status', 'notes', 'marked_by',
    ];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public static function statusOptions(): array
    {
        return [
            'present' => 'Present',
            'late' => 'Late',
            'half_day' => 'Half Day',
            'absent' => 'Absent',
            'holiday' => 'Holiday',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(AccountingEmployee::class, 'employee_id');
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
