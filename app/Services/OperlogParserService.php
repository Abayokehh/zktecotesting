<?php

namespace App\Services;

use App\Models\IclockOperationLog;

class OperlogParserService
{
    public function parse(string $body): array
    {
        $users = [];
        $fingerprints = [];
        $operations = [];
        $userpicPins  = [];
        $biophotoPins = [];

        foreach (preg_split('/\r?\n/', trim($body)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Pisahkan prefix dari payload — bisa dipisah spasi atau tab
            [$prefix, $payload] = array_pad(preg_split('/[ \t]+/', $line, 2), 2, '');

            if ($prefix === 'USER') {
                $users[] = $this->parseUser($payload, $line);
                continue;
            }

            if ($prefix === 'FP') {
                $fingerprints[] = $this->parseFingerprint($payload, $line);
                continue;
            }

            if ($prefix === 'OPLOG') {
                $operations[] = $this->parseOperation($payload, $line);
                continue;
            }

            // USERPIC/BIOPHOTO = foto yang di-push balik dari device
            if ($prefix === 'USERPIC') {
                $fields = $this->toMap($payload);
                $pin = trim($fields['PIN'] ?? '');
                if ($pin !== '') {
                    $userpicPins[] = $pin;
                }
                continue;
            }

            if ($prefix === 'BIOPHOTO') {
                $fields = $this->toMap($payload);
                $pin = trim($fields['PIN'] ?? '');
                if ($pin !== '') {
                    $biophotoPins[] = $pin;
                }
                continue;
            }
        }

        return [
            'users'        => $users,
            'fingerprints' => $fingerprints,
            'operations'   => $operations,
            'userpicPins'  => array_unique($userpicPins),
            'biophotoPins' => array_unique($biophotoPins),
        ];
    }

    private function parseUser(string $payload, string $raw): array
    {
        $fields = $this->toMap($payload);

        return [
            'pin' => $fields['PIN'] ?? '',
            'name' => $fields['Name'] ?? '',
            'password' => $fields['Passwd'] ?? '',
            'card' => $fields['Card'] ?? '',
            'group_id' => $fields['Grp'] ?? '1',
            'tz' => $fields['TZ'] ?? '',
            'privileges' => $fields['Pri'] ?? '0',
            'verify' => $fields['Verify'] ?? '',
            'vice_card' => $fields['ViceCard'] ?? '',
            'raw_data' => $raw,
        ];
    }

    private function parseFingerprint(string $payload, string $raw): array
    {
        $fields = $this->toMap($payload);

        return [
            'pin' => $fields['PIN'] ?? '',
            'fid' => $fields['FID'] ?? '',
            'tmp' => $fields['TMP'] ?? '',
            'raw_data' => $raw,
        ];
    }

    private function parseOperation(string $payload, string $raw): array
    {
        $fields = array_map('trim', explode("\t", $payload));
        $operationCode = $fields[0] ?? '';

        return [
            'operation' => $operationCode,
            'operation_name' => IclockOperationLog::OPERATIONS[$operationCode] ?? 'Unknown',
            'admin' => $fields[1] ?? '',
            'log_time' => $fields[2] ?? null,
            'object' => $fields[3] ?? '',
            'param_1' => $fields[4] ?? '',
            'param_2' => $fields[5] ?? '',
            'param_3' => $fields[6] ?? '',
            'raw_data' => $raw,
        ];
    }

    private function toMap(string $payload): array
    {
        $values = [];

        foreach (preg_split('/\t+/', $payload) as $item) {
            if (! str_contains($item, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $item, 2);
            $values[trim($key)] = trim($value);
        }

        return $values;
    }
}
