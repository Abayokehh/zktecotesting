<?php

namespace App\Http\Controllers\Adms;

use App\Http\Controllers\Controller;
use App\Models\IclockBiodata;
use App\Models\IclockFingerprint;
use App\Models\IclockOperationLog;
use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use App\Models\IclockTransaction;
use App\Models\IclockUser;
use App\Services\AdmsProtocolService;
use App\Services\AttlogParserService;
use App\Services\OperlogParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CdataController extends Controller
{
    public function __construct(
        private readonly AdmsProtocolService $protocolService,
        private readonly AttlogParserService $attlogParser,
        private readonly OperlogParserService $operlogParser,
    ) {
    }

    public function index(Request $request)
    {
        $serialNumber = (string) $request->query('SN', 'UNKNOWN');
        $terminal = $this->touchTerminal($serialNumber, $request);

        Log::channel('adms')->info('GET /iclock/cdata', [
            'query' => $request->query(),
            'sn' => $serialNumber,
        ]);

        if ($request->query('type') === 'time') {
            return response($this->protocolService->getTimeResponse($terminal->terminal_tz))
                ->header('Content-Type', 'text/plain');
        }

        if ($request->has('options') || $serialNumber !== 'UNKNOWN') {
            return response($this->protocolService->getOptionsResponse($serialNumber, $terminal))
                ->header('Content-Type', 'text/plain');
        }

        return response('OK')->header('Content-Type', 'text/plain');
    }

    public function store(Request $request)
    {
        $serialNumber = (string) $request->query('SN', 'UNKNOWN');
        $table = strtoupper((string) $request->query('table', ''));
        $body = $request->getContent();
        $terminal = $this->touchTerminal($serialNumber, $request);

        Log::channel('adms')->info('POST /iclock/cdata', [
            'query' => $request->query(),
            'sn' => $serialNumber,
            'table' => $table,
            'length' => strlen($body),
        ]);

        $count = match ($table) {
            'ATTLOG'   => $this->storeAttlog($serialNumber, $terminal, $body, (string) $request->query('Stamp', '')),
            'OPERLOG'  => $this->storeOperlog($serialNumber, $terminal, $body, (string) $request->query('OpStamp', '')),
            'USERINFO' => $this->storeUserinfo($serialNumber, $body),
            'BIODATA'  => $this->storeBiodata($serialNumber, $body),
            default    => 0,
        };

        return response('OK:'.$count)->header('Content-Type', 'text/plain');
    }

    private function touchTerminal(string $serialNumber, Request $request): IclockTerminal
    {
        $terminal = IclockTerminal::firstOrCreate(
            ['sn' => $serialNumber],
            [
                'alias' => 'Auto add',
                'ip_address' => $request->ip(),
                'push_ver' => (string) $request->query('pushver', ''),
            ],
        );

        $attributes = [
            'last_activity' => now(),
            'ip_address' => $request->ip(),
        ];

        $pushVersion = (string) $request->query('pushver', '');
        if ($pushVersion !== '') {
            $attributes['push_ver'] = $pushVersion;
        }

        $infoAttributes = $this->protocolService->parseInfoString($request->query('INFO'));
        $terminal->fill(array_merge($attributes, $infoAttributes));
        $terminal->save();

        return $terminal->refresh();
    }

    private function storeAttlog(string $serialNumber, IclockTerminal $terminal, string $body, string $stamp): int
    {
        $rows = $this->attlogParser->parse($body);
        $inserted = 0;

        foreach ($rows as $row) {
            if ($row['emp_code'] === '' || $row['punch_time'] === '') {
                continue;
            }

            IclockTransaction::create([
                ...$row,
                'terminal_sn' => $serialNumber,
                'terminal_alias' => $terminal->alias,
            ]);

            $inserted++;
        }

        $terminal->fill([
            'stamp' => $stamp !== '' ? (int) $stamp : $terminal->stamp,
            'transaction_count' => IclockTransaction::where('terminal_sn', $serialNumber)->count(),
            'last_activity' => now(),
        ])->save();

        return $inserted;
    }

    private function storeOperlog(string $serialNumber, IclockTerminal $terminal, string $body, string $operationStamp): int
    {
        $parsed = $this->operlogParser->parse($body);

        Log::channel('adms')->info('storeOperlog parsed', [
            'sn'           => $serialNumber,
            'users'        => count($parsed['users']),
            'fingerprints' => count($parsed['fingerprints']),
            'operations'   => count($parsed['operations']),
            'userpics'     => count($parsed['userpicPins'] ?? []),
            'biophotos'    => count($parsed['biophotoPins'] ?? []),
            'body_preview' => substr($body, 0, 300),
        ]);

        $inserted = 0;

        foreach ($parsed['users'] as $user) {
            if ($user['pin'] === '') {
                continue;
            }

            IclockUser::updateOrCreate(
                ['pin' => $user['pin'], 'terminal_sn' => $serialNumber],
                [...$user, 'terminal_sn' => $serialNumber, 'last_pulled_at' => now()],
            );
            $inserted++;
        }

        foreach ($parsed['fingerprints'] as $fingerprint) {
            if ($fingerprint['pin'] === '' || $fingerprint['fid'] === '') {
                continue;
            }

            IclockFingerprint::updateOrCreate(
                [
                    'pin' => $fingerprint['pin'],
                    'fid' => $fingerprint['fid'],
                    'terminal_sn' => $serialNumber,
                ],
                [...$fingerprint, 'terminal_sn' => $serialNumber],
            );

            IclockUser::where('terminal_sn', $serialNumber)
                ->where('pin', $fingerprint['pin'])
                ->update(['last_pulled_at' => now()]);

            $inserted++;
        }

        foreach ($parsed['operations'] as $operation) {
            IclockOperationLog::create([
                ...$operation,
                'terminal_sn' => $serialNumber,
            ]);
            $inserted++;

            // OPLOG 4  = Delete Face  → field 'object' adalah PIN admin, bukan target; tidak auto-clear
            // OPLOG 9  = Delete User  → hapus semua biometrik
            // OPLOG 10 = Delete FP    → hapus sidik jari
            // OPLOG 71 = Edit User    → antrean query balik
            $pin = trim((string) ($operation['object'] ?? ''));
            if ($pin !== '') {
                if ($operation['operation'] === '4') {
                    Log::channel('adms')->info('OPLOG 4: aksi face di mesin', ['sn' => $serialNumber, 'raw' => $operation['raw_data'] ?? '']);
                } elseif ($operation['operation'] === '9') {
                    IclockFingerprint::where('terminal_sn', $serialNumber)->where('pin', $pin)->delete();
                    IclockBiodata::where('terminal_sn', $serialNumber)->where('pin', $pin)->delete();
                    Log::channel('adms')->info('OPLOG 9: hapus semua biometrik user', ['sn' => $serialNumber, 'pin' => $pin]);
                } elseif ($operation['operation'] === '10') {
                    IclockFingerprint::where('terminal_sn', $serialNumber)->where('pin', $pin)->delete();
                    IclockBiodata::where('terminal_sn', $serialNumber)->where('pin', $pin)->where('type', 1)->delete();
                    Log::channel('adms')->info('OPLOG 10: hapus sidik jari user', ['sn' => $serialNumber, 'pin' => $pin]);
                } elseif ($operation['operation'] === '71') {
                    $alreadyQueued = IclockTerminalCommand::where('terminal_sn', $serialNumber)
                        ->where('command', 'DATA QUERY USERINFO PIN=' . $pin)
                        ->whereIn('status', ['pending', 'sent'])
                        ->exists();
                    if (! $alreadyQueued) {
                        IclockTerminalCommand::create([
                            'terminal_sn' => $serialNumber,
                            'command'     => 'DATA QUERY USERINFO PIN=' . $pin,
                            'status'      => 'pending',
                        ]);
                        Log::channel('adms')->info('OPLOG 71: antrean DATA QUERY USERINFO', ['sn' => $serialNumber, 'pin' => $pin]);
                    }
                }
            }
        }

        foreach (($parsed['userpicPins'] ?? []) as $picPin) {
            IclockUser::where('terminal_sn', $serialNumber)
                ->where('pin', $picPin)
                ->whereNull('profile_photo_sent_at')
                ->update(['profile_photo_sent_at' => now()]);
        }
        if (! empty($parsed['userpicPins'])) {
            Log::channel('adms')->info('USERPIC push dari device', ['sn' => $serialNumber, 'pins' => $parsed['userpicPins']]);
        }

        foreach (($parsed['biophotoPins'] ?? []) as $bioPin) {
            IclockUser::where('terminal_sn', $serialNumber)
                ->where('pin', $bioPin)
                ->whereNull('face_sent_at')
                ->update(['face_sent_at' => now()]);
        }
        if (! empty($parsed['biophotoPins'])) {
            Log::channel('adms')->info('BIOPHOTO push dari device', ['sn' => $serialNumber, 'pins' => $parsed['biophotoPins']]);
        }

        $terminal->fill([
            'op_stamp' => $operationStamp !== '' ? (int) $operationStamp : $terminal->op_stamp,
            'user_count' => IclockUser::where('terminal_sn', $serialNumber)->count(),
            'fp_count' => IclockFingerprint::where('terminal_sn', $serialNumber)->count(),
            'last_activity' => now(),
        ])->save();

        return $inserted;
    }

    private function storeBiodata(string $serialNumber, string $body): int
    {
        $inserted = 0;
        $now = now();

        foreach (preg_split('/\r?\n/', trim($body)) as $line) {
            $line = trim($line);
            if ($line === '' || ! str_starts_with(strtoupper($line), 'BIODATA')) {
                continue;
            }

            $fields = [];
            foreach (preg_split('/[\t ]+/', $line) as $token) {
                if (! str_contains($token, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $token, 2);
                $fields[trim($key)] = trim($value);
            }

            $pin = $fields['Pin'] ?? ($fields['PIN'] ?? '');
            if ($pin === '' || ! isset($fields['Tmp'])) {
                continue;
            }

            $type = (int) ($fields['Type'] ?? 9);
            $no   = (int) ($fields['No'] ?? 0);

            IclockBiodata::updateOrCreate(
                [
                    'pin'         => $pin,
                    'no'          => $no,
                    'type'        => $type,
                    'terminal_sn' => $serialNumber,
                ],
                [
                    'index'     => (int) ($fields['Index'] ?? 0),
                    'valid'     => (int) ($fields['Valid'] ?? 1),
                    'duress'    => (int) ($fields['Duress'] ?? 0),
                    'major_ver' => (int) ($fields['MajorVer'] ?? 0),
                    'minor_ver' => (int) ($fields['MinorVer'] ?? 0),
                    'format'    => (int) ($fields['Format'] ?? 0),
                    'tmp'       => $fields['Tmp'],
                    'raw_data'  => $line,
                ],
            );

            if ($type === 1) {
                IclockFingerprint::updateOrCreate(
                    ['pin' => $pin, 'fid' => $no, 'terminal_sn' => $serialNumber],
                    ['tmp' => $fields['Tmp'], 'raw_data' => $line],
                );
            }

            IclockUser::where('terminal_sn', $serialNumber)
                ->where('pin', $pin)
                ->update(['last_pulled_at' => $now]);

            $inserted++;
        }

        return $inserted;
    }

    private function storeUserinfo(string $serialNumber, string $body): int
    {
        $inserted = 0;

        foreach (preg_split('/\r?\n/', trim($body)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $fields = [];
            foreach (preg_split('/\t+/', $line) as $item) {
                if (! str_contains($item, '=')) {
                    continue;
                }

                [$key, $value] = explode('=', $item, 2);
                $fields[trim($key)] = trim($value);
            }

            if (($fields['PIN'] ?? '') === '') {
                continue;
            }

            IclockUser::updateOrCreate(
                ['pin' => $fields['PIN'], 'terminal_sn' => $serialNumber],
                [
                    'pin' => $fields['PIN'],
                    'name' => $fields['Name'] ?? '',
                    'password' => $fields['Passwd'] ?? '',
                    'card' => $fields['Card'] ?? '',
                    'group_id' => $fields['Grp'] ?? '1',
                    'tz' => $fields['TZ'] ?? '',
                    'privileges' => $fields['Pri'] ?? '0',
                    'verify' => $fields['Verify'] ?? '',
                    'vice_card' => $fields['ViceCard'] ?? '',
                    'terminal_sn' => $serialNumber,
                    'raw_data' => $line,
                    'last_pulled_at' => now(),
                ],
            );

            $inserted++;
        }

        return $inserted;
    }
}
