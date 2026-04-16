<?php

namespace App\Console\Commands;

use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use Illuminate\Console\Command;

class SetUserPrivilegeCommand extends Command
{
    protected $signature = 'adms:set-user-priv
        {pin : User PIN (e.g. 10000001)}
        {--pri=14 : Privilege level (14 = Super Admin)}
        {--sn= : Device serial number (auto-detect if only one device)}
        {--name=Superadmin : User display name}';

    protected $description = 'Queue a USERINFO command to set user privilege on ADMS device';

    public function handle(): int
    {
        $pin = (string) $this->argument('pin');
        $pri = (string) $this->option('pri');
        $name = (string) $this->option('name');

        $sn = (string) $this->option('sn');
        if ($sn === '') {
            $sns = IclockTerminal::pluck('sn');
            if ($sns->count() === 0) {
                $this->error('No devices registered. Specify --sn explicitly.');
                return 1;
            }

            if ($sns->count() === 1) {
                $sn = (string) $sns->first();
            } else {
                $sn = (string) $this->choice('Multiple devices found. Select one:', $sns->toArray());
            }
        }

        $cmd = "DATA UPDATE USERINFO PIN={$pin}\tName={$name}\tPri={$pri}\tPasswd=\tCard=\t\tGrp=1\tVerify=0";

        $row = IclockTerminalCommand::create([
            'terminal_sn' => $sn,
            'command' => $cmd,
        ]);

        $this->info("Queued USERINFO privilege update. ID: {$row->id}");
        $this->line('Check result with:');
        $this->line("  php artisan adms:check-enroll {$row->id}");

        return 0;
    }
}
