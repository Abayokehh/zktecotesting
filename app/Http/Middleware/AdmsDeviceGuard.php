<?php

namespace App\Http\Middleware;

use App\Models\IclockTerminal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class AdmsDeviceGuard
{
    /**
     * Respons "OK" teks biasa untuk menolak device secara diam-diam
     * tanpa memicu logika error/retry pada device.
     */
    private const SILENT_OK = 'OK';

    public function handle(Request $request, Closure $next): Response
    {
        $sn = (string) $request->query('SN', '');

        // ── Lapisan 1: Validasi keberadaan & format SN ──────────────────────────
        // Serial number ZKTeco bersifat alfanumerik/tanda hubung, maksimal 64 karakter.
        // Tolak nilai kosong, terlalu panjang, atau mencurigakan.
        if ($sn === '' || ! preg_match('/^[\w\-]{1,64}$/', $sn)) {
            Log::channel('adms')->warning('ADMS guard: SN tidak valid atau kosong', [
                'sn_raw' => mb_substr($sn, 0, 80),
                'ip'     => $request->ip(),
                'path'   => $request->path(),
            ]);

            return response(self::SILENT_OK)->header('Content-Type', 'text/plain');
        }

        // ── Lapisan 2: Daftar Whitelist IP ───────────────────────────────────────
        $allowedIps = (string) config('adms.allowed_ips', '');
        if ($allowedIps !== '') {
            $ipList = array_values(array_filter(array_map('trim', explode(',', $allowedIps))));
            $sourceIp = (string) $request->ip();

            if (! IpUtils::checkIp($sourceIp, $ipList)) {
                Log::channel('adms')->warning('ADMS guard: IP sumber tidak ada di Whitelist ', [
                    'sn' => $sn,
                    'ip' => $sourceIp,
                ]);

                // Kembalikan HTTP 403 agar device tidak bereaksi
                return response('FORBIDDEN', 403)->header('Content-Type', 'text/plain');
            }
        }

        // ── Lapisan 3: Rate limiting per device ────────────────────────────────────────
        $maxPerMinute = (int) config('adms.rate_limit', 120);
        if ($maxPerMinute > 0) {
            $key = 'adms_sn:'.$sn;

            if (RateLimiter::tooManyAttempts($key, $maxPerMinute)) {
                Log::channel('adms')->warning('ADMS guard: batas rate limit terlampaui', [
                    'sn' => $sn,
                    'ip' => $request->ip(),
                ]);

                // Silent OK mencegah device masuk ke loop retry.
                return response(self::SILENT_OK)->header('Content-Type', 'text/plain');
            }

            RateLimiter::hit($key, 60); // jendela decay = 60 detik
        }

        // ── Lapisan 4: Gerbang approval device ──────────────────────────────────────
        // Aktif hanya saat ADMS_REQUIRE_APPROVAL=true.
        // GET /cdata (init handshake) selalu diizinkan agar device dapat mendaftar sendiri dan muncul di dashboard untuk disetujui admin.
        $requireApproval = (bool) config('adms.require_approval', false);
        $isInitHandshake = $request->isMethod('GET') && str_ends_with($request->path(), 'cdata');

        if ($requireApproval && ! $isInitHandshake) {
            $terminal = IclockTerminal::where('sn', $sn)->first();

            if ($terminal !== null && ! $terminal->is_approved) {
                Log::channel('adms')->info('ADMS guard: device belum disetujui, diblokir diam-diam', [
                    'sn' => $sn,
                    'ip' => $request->ip(),
                ]);

                return response(self::SILENT_OK)->header('Content-Type', 'text/plain');
            }
        }

        return $next($request);
    }

    private function extractCommKey(Request $request): ?string
    {
        $paramsRaw = (string) config('adms.commkey_params', 'CommKey,commkey,COMKey,key,Key');
        $params = array_values(array_filter(array_map('trim', explode(',', $paramsRaw))));

        foreach ($params as $param) {
            $value = $request->query($param);
            if ($value !== null && (string) $value !== '') {
                return (string) $value;
            }
        }

        return null;
    }
}
