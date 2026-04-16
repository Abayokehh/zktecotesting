<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockUser extends Model
{
    protected $table = 'iclock_user';

    protected $fillable = [
        'pin',
        'name',
        'password',
        'card',
        'group_id',
        'tz',
        'privileges',
        'verify',
        'vice_card',
        'terminal_sn',
        'raw_data',
        'biometric_photo_path',
        'face_sent_at',
        'profile_photo_path',
        'profile_photo_sent_at',
        'last_pulled_at',
    ];
}
