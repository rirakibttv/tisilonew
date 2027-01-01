<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = [
        'full_name', 'mobile', 'email', 'subject', 'message', 'read_at', 'channel',
        'delivery_status', 'provider', 'provider_message_id', 'sent_at', 'failure_reason',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'sent_at' => 'datetime'];
    }
}
