<?php

namespace App\Console\Commands;

use App\Models\IclockTerminalCommand;
use Illuminate\Console\Command;

class CheckEnrollResult extends Command
{
    protected $signature = 'adms:check-enroll {ids* : Command IDs to check}';
    protected $description = 'Check the result of queued ADMS enroll commands';

    public function handle(): int
    {
        $ids = $this->argument('ids');

        $rows = IclockTerminalCommand::whereIn('id', $ids)
            ->get(['id', 'command', 'status', 'return_value', 'updated_at']);

        $table = $rows->map(function ($r) {
            // Extract command type (first ~40 chars)
            $cmdShort = mb_substr($r->command, 0, 50);
            if (mb_strlen($r->command) > 50) {
                $cmdShort .= '...';
            }

            // Parse Return code from return_value
            $returnCode = '-';
            if ($r->return_value && preg_match('/Return=(-?\d+)/', $r->return_value, $m)) {
                $returnCode = $m[1];
            }

            return [
                'ID'      => $r->id,
                'Command' => $cmdShort,
                'Status'  => $r->status,
                'Return'  => $returnCode,
                'Updated' => $r->updated_at?->format('H:i:s') ?? '-',
            ];
        });

        $this->table(['ID', 'Command', 'Status', 'Return', 'Updated'], $table->toArray());

        $pending = $rows->where('status', 'pending')->count();
        if ($pending > 0) {
            $this->warn("{$pending} command(s) still pending — device hasn't polled yet.");
        }

        return 0;
    }
}
