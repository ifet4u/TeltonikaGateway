<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsIncoming extends Model
{
    protected $table = 'sms_incoming';

    protected $fillable = [
        'dedupe_hash',
        'modem_id',
        'teltonika_id',
        'sender',
        'body',
        'device_date_raw',
        'received_at',
        'raw_json',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'raw_json' => 'array',
        ];
    }
}
