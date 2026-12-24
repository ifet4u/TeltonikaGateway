<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsOutgoing extends Model
{
    protected $table = 'sms_outgoing';

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNCERTAIN = 'uncertain';

    protected $fillable = [
        'idempotency_key',
        'client_app',
        'recipient',
        'body',
        'encoding',
        'segments',
        'status',
        'attempts',
        'error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'segments' => 'integer',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
