<?php

namespace App\Console\Commands;

use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use Illuminate\Console\Command;

class TestBioPhotoCommand extends Command
{
    protected $signature = 'adms:test-biophoto
        {pin : User PIN}
        {photo : Path to JPG file}
        {--sn= : Device serial number (auto-detect if only one device)}
        {--name= : Optional user name — jika diset, antrekan USERINFO dulu sebelum BIOPHOTO}
        {--all-variants : Queue semua varian format untuk debugging (default: hanya format terbukti)}';

    protected $description = 'Queue DATA UPDATE BIOPHOTO ke device. Default: format terbukti PIN\tType=9\tSize=<b64_size>\tContent=<base64>';

    public function handle(): int
    {
        $pin  = (string) $this->argument('pin');
        $photo = (string) $this->argument('photo');
        $sn   = $this->resolveSn((string) $this->option('sn'));

        if ($sn === null) {
            return 1;
        }

        if (!is_file($photo)) {
            $this->error("Photo file not found: {$photo}");
            return 1;
        }

        $bytes = file_get_contents($photo);
        if ($bytes === false) {
            $this->error("Failed to read photo file: {$photo}");
            return 1;
        }

        $fileSize = strlen($bytes);
        $b64      = base64_encode($bytes);
        $b64Size  = strlen($b64);
        $name     = trim((string) ($this->option('name') ?? ''));

        $this->info("Device SN         : {$sn}");
        $this->info("PIN               : {$pin}");
        $this->info("Photo             : {$photo}");
        $this->info("File size (bytes) : {$fileSize}");
        $this->info("Base64 size (char): {$b64Size}");
        $this->newLine();

        $queued = [];

        // Jika --name diberikan, kirim USERINFO lebih dulu
        if ($name !== '') {
            $cmd = "DATA UPDATE USERINFO PIN={$pin}\tName={$name}\tPri=0\tPasswd=\tCard=\tGrp=1\tVerify=0";
            $queued[] = $this->queue($sn, 'USERINFO', $cmd);
        }

        if ((bool) $this->option('all-variants')) {
            // Mode debug: queue semua varian untuk menemukan format yang diterima device
            $host = '192.168.68.102:6060';
            $url  = "http://{$host}/iclock/biophoto/{$pin}.jpg";

            $variants = [
                'B64SIZE_NO_FILENAME'  => "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$b64Size}\tContent={$b64}",
                'FILESIZE_NO_FILENAME' => "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$fileSize}\tContent={$b64}",
                'SIZE0_NO_FILENAME'    => "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize=0\tContent={$b64}",
                'B64SIZE_WITH_FNAME'   => "DATA UPDATE BIOPHOTO PIN={$pin}\tFileName={$pin}.jpg\tType=9\tSize={$b64Size}\tContent={$b64}",
                'URL_FILESIZE'         => "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$fileSize}\tUrl={$url}",
                'URL_SIZE0'            => "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize=0\tUrl={$url}",
            ];

            foreach ($variants as $label => $cmd) {
                $queued[] = $this->queue($sn, $label, $cmd);
            }
        } else {
            // Default: format terbukti berhasil
            $cmd = "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$b64Size}\tContent={$b64}";
            $queued[] = $this->queue($sn, 'BIOPHOTO', $cmd);
        }

        $ids = array_column($queued, 'id');

        $this->newLine();
        $this->info('Periksa hasil dengan:');
        $this->line('  php artisan adms:check-enroll ' . implode(' ', $ids));

        return 0;
    }

    private function queue(string $sn, string $type, string $command): array
    {
        $row = IclockTerminalCommand::create([
            'terminal_sn' => $sn,
            'command' => $command,
        ]);

        $this->line("  Queued {$type} -> ID {$row->id}");

        return ['id' => $row->id, 'type' => $type];
    }

    private function resolveSn(string $snOption): ?string
    {
        if ($snOption !== '') {
            return $snOption;
        }

        $sns = IclockTerminal::pluck('sn');
        if ($sns->count() === 0) {
            $this->error('No devices registered. Specify --sn explicitly.');
            return null;
        }

        if ($sns->count() === 1) {
            return (string) $sns->first();
        }

        return (string) $this->choice('Multiple devices found. Select one:', $sns->toArray());
    }
}
