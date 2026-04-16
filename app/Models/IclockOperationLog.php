<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockOperationLog extends Model
{
    protected $table = 'iclock_operationlog';

    protected $fillable = [
        'terminal_sn',
        'operation',
        'operation_name',
        'admin',
        'log_time',
        'object',
        'param_1',
        'param_2',
        'param_3',
        'raw_data',
    ];

    public const OPERATIONS = [
        '0' => 'Startup',
        '1' => 'Shutdown',
        '2' => 'Validation Failure',
        '3' => 'Alarm',
        '4' => 'Enter Menu',
        '5' => 'Change Settings',
        '6' => 'Register Fingerprint',
        '7' => 'Register Password',
        '8' => 'Register Card',
        '9' => 'Delete User',
        '10' => 'Delete Fingerprints',
        '11' => 'Delete Password',
        '12' => 'Delete RF Card',
        '13' => 'Remove Data',
        '21' => 'Set Time',
        '22' => 'Restore Factory Settings',
        '23' => 'Delete Access Records',
        '24' => 'Remove Administrator Rights',
        '29' => 'Unlock',
        '30' => 'Register New User',
        '31' => 'Fingerprint Attribute Changed',
        '32' => 'Stress Alarm',
        '71' => 'Edit User Info',
    ];
}
