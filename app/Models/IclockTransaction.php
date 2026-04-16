<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockTransaction extends Model
{
    protected $table = 'iclock_transaction';

    protected $fillable = [
        'emp_code',
        'punch_time',
        'punch_state',
        'verify_type',
        'work_code',
        'reserved',
        'terminal_sn',
        'terminal_alias',
        'temperature',
        'gps_location',
        'upload_time',
        'area_alias',
        'raw_data',
    ];

    public const PUNCH_STATES = [
        '0' => 'Check In',
        '1' => 'Check Out',
        '2' => 'Break Out',
        '3' => 'Break In',
        '4' => 'OT In',
        '5' => 'OT Out',
    ];

    public const VERIFY_TYPES = [
        0 => 'Password',
        1 => 'Fingerprint',
        2 => 'Card',
        4 => 'Face',
        9 => 'Palm',
        15 => 'Face+Fingerprint',
    ];
}
