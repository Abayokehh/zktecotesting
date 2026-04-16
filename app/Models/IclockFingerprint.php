<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockFingerprint extends Model
{
    protected $table = 'iclock_fingerprint';

    protected $fillable = [
        'pin',
        'fid',
        'tmp',
        'terminal_sn',
        'raw_data',
    ];
}
