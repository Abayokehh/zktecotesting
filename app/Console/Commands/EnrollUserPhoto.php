<?php

namespace App\Console\Commands;

use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use Illuminate\Console\Command;

class EnrollUserPhoto extends Command
{
    protected $signature = 'adms:enroll-photo
        {pin : User PIN (e.g. 10000001)}
        {photo : Path to JPG file}
        {--sn= : Device serial number (auto-detect if only one device)}
        {--name= : User name (sent with USERINFO)}
        {--biodata= : Path to file containing base64 face template (BIODATA Type=9)}
        {--biodata-inline= : Inline base64 face template string}';

    protected $description = 'Enroll a user photo on a ZKTeco device via ADMS push protocol';

    public function handle(): int
    {
        $pin   = $this->argument('pin');
        $photo = $this->argument('photo');
        $sn    = $this->option('sn');
        $name  = $this->option('name');

        // Resolve device SN
        if (!$sn) {
            $terminals = IclockTerminal::pluck('sn');
            if ($terminals->count() === 0) {
                $this->error('No devices registered. Specify --sn explicitly.');
                return 1;
            }
            if ($terminals->count() > 1) {
                $sn = $this->choice('Multiple devices found. Select one:', $terminals->toArray());
            } else {
                $sn = $terminals->first();
            }
        }

        // Read and encode photo
        if (!file_exists($photo)) {
            $this->error("Photo file not found: {$photo}");
            return 1;
        }

        $photoBytes  = file_get_contents($photo);
        $photoBase64 = base64_encode($photoBytes);
        $b64Size     = strlen($photoBase64);
        $fileSize    = strlen($photoBytes);

        $this->info("Device SN : {$sn}");
        $this->info("PIN       : {$pin}");
        $this->info("Photo     : {$photo}");
        $this->info("File size : {$fileSize} bytes");
        $this->info("Base64    : {$b64Size} chars");

        $commands = [];

        // ── 1. USERINFO (optional, ensures user exists) ──────────
        if ($name) {
            $userinfo = "DATA UPDATE USERINFO PIN={$pin}\tName={$name}\tPri=0\tPasswd=\tCard=\t\tGrp=1\tVerify=0";
            $cmd = IclockTerminalCommand::create([
                'terminal_sn' => $sn,
                'command'     => $userinfo,
            ]);
            $commands[] = ['id' => $cmd->id, 'type' => 'USERINFO'];
            $this->line("  Queued USERINFO  → ID {$cmd->id}");
        }

        // ── 2. BIODATA Type=9 (face template for recognition) ───
        $biodataB64 = null;
        if ($this->option('biodata')) {
            $biodataFile = $this->option('biodata');
            if (!file_exists($biodataFile)) {
                $this->error("Biodata file not found: {$biodataFile}");
                return 1;
            }
            $biodataB64 = trim(file_get_contents($biodataFile));
        } elseif ($this->option('biodata-inline')) {
            $biodataB64 = trim($this->option('biodata-inline'));
        }

        if ($biodataB64) {
            $biodata = "DATA UPDATE BIODATA Pin={$pin}\tNo=0\tIndex=0\tValid=1\tDuress=0\tType=9\tMajorVer=36\tMinorVer=1\tTmp={$biodataB64}";
            $cmd = IclockTerminalCommand::create([
                'terminal_sn' => $sn,
                'command'     => $biodata,
            ]);
            $commands[] = ['id' => $cmd->id, 'type' => 'BIODATA'];
            $this->line("  Queued BIODATA   → ID {$cmd->id}");
        }

        // ── 3. USERPIC with base64 Content ───────────────────────
        // Format discovered from ZKBioTime sniff:
        //   DATA UPDATE USERPIC PIN=xxx\tSize=<b64_length>\tContent=<base64_jpg>
        $userpic = "DATA UPDATE USERPIC PIN={$pin}\tSize={$b64Size}\tContent={$photoBase64}";
        $cmd = IclockTerminalCommand::create([
            'terminal_sn' => $sn,
            'command'     => $userpic,
        ]);
        $commands[] = ['id' => $cmd->id, 'type' => 'USERPIC'];
        $this->line("  Queued USERPIC   → ID {$cmd->id}");

        $this->newLine();
        $this->info('Commands queued. Device will receive them on next poll.');
        $this->info('Check results with:');
        $this->line("  php artisan adms:check-enroll " . implode(' ', array_column($commands, 'id')));

        return 0;
    }
}
