<?php

namespace App\Services;

class AttlogParserService
{
    public function parse(string $body): array
    {
        $rows = [];

        foreach (preg_split('/\r?\n/', trim($body)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $fields = explode("\t", $line);

            $rows[] = [
                'emp_code' => trim($fields[0] ?? ''),
                'punch_time' => trim($fields[1] ?? ''),
                'punch_state' => trim($fields[2] ?? '0'),
                'verify_type' => (int) trim($fields[3] ?? '0'),
                'work_code' => trim($fields[4] ?? ''),
                'reserved' => trim($fields[5] ?? ''),
                'raw_data' => $line,
            ];
        }

        return $rows;
    }
}
