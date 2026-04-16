<?php

namespace App\Http\Middleware;

use App\Models\AdmsRawRequestLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdmsRawLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $serialNumber = (string) $request->query('SN', '');
        $endpoint = '/'.ltrim($request->path(), '/');
        $body = $request->getContent();
        $table = strtoupper((string) $request->query('table', '')) ?: null;

        $response = $next($request);

        $responseText = method_exists($response, 'getContent') ? (string) $response->getContent() : '';
        $parsedRecords = 0;
        if (preg_match('/^OK:(\d+)$/', trim($responseText), $matches) === 1) {
            $parsedRecords = (int) $matches[1];
        }

        $storedBody = $body;

        $isPollingEndpoint = in_array($endpoint, ['/iclock/getrequest', '/iclock/ping'], true);
        $hasCommandPayload = $endpoint === '/iclock/getrequest' && str_starts_with(trim($responseText), 'C:');
        $shouldPersist = ! $isPollingEndpoint || $hasCommandPayload;

        if (! $shouldPersist) {
            return $response;
        }

        AdmsRawRequestLog::create([
            'device_sn' => $serialNumber !== '' ? $serialNumber : null,
            'device_ip' => $request->ip(),
            'http_method' => $request->method(),
            'endpoint' => $endpoint,
            'query_string' => $request->getQueryString(),
            'headers' => json_encode($request->headers->all(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'body' => $storedBody,
            'body_size' => strlen($body),
            'table_type' => $table,
            'parsed_records' => $parsedRecords,
            'push_ver' => (string) $request->query('pushver', ''),
            'response_sent' => $responseText,
            'processing_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        return $response;
    }
}
