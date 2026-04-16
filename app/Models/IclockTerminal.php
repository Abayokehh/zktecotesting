<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockTerminal extends Model
{
    protected $table = 'iclock_terminal';

    protected $fillable = [
        'sn',
        'is_approved',
        'approved_at',
        'alias',
        'ip_address',
        'fw_ver',
        'push_ver',
        'state',
        'terminal_tz',
        'last_activity',
        'last_user_sync_at',
        'user_count',
        'fp_count',
        'face_count',
        'palm_count',
        'transaction_count',
        'push_time',
        'transfer_time',
        'transfer_interval',
        'heartbeat',
        'realtime',
        'request_delay',
        'is_attendance',
        'stamp',
        'op_stamp',
        'photo_stamp',
    ];

    protected function casts(): array
    {
        return [
            'last_activity' => 'datetime',
            'approved_at'   => 'datetime',
            'is_approved'   => 'boolean',
            'is_attendance' => 'boolean',
        ];
    }
}
