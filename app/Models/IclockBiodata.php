<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockBiodata extends Model
{
    protected $table = 'iclock_biodata';

    protected $fillable = [
        'pin',
        'no',
        'index',
        'valid',
        'duress',
        'type',
        'major_ver',
        'minor_ver',
        'format',
        'tmp',
        'terminal_sn',
        'raw_data',
    ];

    /**
     * Nama tipe yang dapat dibaca manusia.
     */
    public function getTypeNameAttribute(): string
    {
        return match ((int) $this->type) {
            9  => 'Face',
            10 => 'Palm',
            1  => 'Fingerprint',
            default => 'Unknown('.$this->type.')',
        };
    }
}
