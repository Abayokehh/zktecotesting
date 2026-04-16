<?php

namespace App\Services;

use App\Models\IclockTerminal;

class AdmsProtocolService
{
    public function getOptionsResponse(string $serialNumber, IclockTerminal $terminal): string
    {
        $time = now()->setTimezone($this->timezoneName($terminal->terminal_tz));

        return implode("\n", [
            "GET OPTION FROM: {$serialNumber}",
            "Stamp={$terminal->stamp}",
            "OpStamp={$terminal->op_stamp}",
            "PhotoStamp={$terminal->photo_stamp}",
            'ErrorDelay=60',
            "Delay={$terminal->heartbeat}",
            "TransTimes={$terminal->transfer_time}",
            "TransInterval={$terminal->transfer_interval}",
            'TransFlag=1111000000',
            "Realtime={$terminal->realtime}",
            'Encrypt=0',
            'PushProtVer=2.4.1',
            'ServerVer=Laravel-ADMS',
            "RequestDelay={$terminal->request_delay}",
            'ServerTime='.$time->format('Y-m-d H:i:s'),
            'TimeZone='.$terminal->terminal_tz,
        ]);
    }

    public function getTimeResponse(int $timezoneOffset = 7): string
    {
        $time = now()->setTimezone($this->timezoneName($timezoneOffset));

        return 'Time='.$time->format('Y-m-d\TH:i:s');
    }

    public function buildCommandPayload(iterable $commands): string
    {
        $lines = [];

        foreach ($commands as $command) {
            $lines[] = sprintf('C:%d:%s', $command->id, $command->command);
        }

        return $lines === [] ? 'OK' : implode("\n", $lines);
    }

    public function parseInfoString(?string $info): array
    {
        if ($info === null || $info === '') {
            return [];
        }

        if (str_contains($info, ',')) {
            $parts = array_map('trim', explode(',', $info));

            return array_filter([
                'fw_ver' => $parts[0] ?? null,
                'user_count' => $this->toInt($parts[1] ?? null),
                'fp_count' => $this->toInt($parts[2] ?? null),
                'transaction_count' => $this->toInt($parts[3] ?? null),
                'ip_address' => $parts[4] ?? null,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        $parsed = [];
        foreach (preg_split('/\t+/', $info) as $chunk) {
            if (! str_contains($chunk, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $chunk, 2);
            $parsed[trim($key)] = trim($value);
        }

        return array_filter([
            'fw_ver' => $parsed['FWVersion'] ?? $parsed['~FWVersion'] ?? null,
            'user_count' => $this->toInt($parsed['UserCount'] ?? null),
            'fp_count' => $this->toInt($parsed['FPCount'] ?? null),
            'transaction_count' => $this->toInt($parsed['TransactionCount'] ?? null),
            'ip_address' => $parsed['IPAddress'] ?? null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private function timezoneName(int $offset): string
    {
        return match ($offset) {
            7 => 'Asia/Jakarta',
            8 => 'Asia/Singapore',
            9 => 'Asia/Tokyo',
            0 => 'UTC',
            default => 'UTC',
        };
    }

    private function toInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
