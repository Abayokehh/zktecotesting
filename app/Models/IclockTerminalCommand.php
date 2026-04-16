<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IclockTerminalCommand extends Model
{
    protected $table = 'iclock_terminal_command';

    protected $fillable = [
        'terminal_sn',
        'command',
        'status',
        'return_value',
        'sent_at',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }
}
