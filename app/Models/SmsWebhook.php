<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsWebhook extends Model
{
    protected $table = 'sms_webhooks';

    protected $fillable = [
        'client_app',
        'url',
        'is_active',
        'last_status',
        'last_error',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_status' => 'integer',
            'last_sent_at' => 'datetime',
        ];
    }
}
