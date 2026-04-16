<?php

namespace App\Http\Controllers\Adms;

use App\Http\Controllers\Controller;
use App\Models\IclockBiodata;
use App\Models\IclockFingerprint;
use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use App\Models\IclockUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DeviceCmdController extends Controller
{
    public function __invoke(Request $request)
    {
        $serialNumber = (string) $request->query('SN', 'UNKNOWN');
        $body = $request->getContent();

        Log::channel('adms')->info('POST /iclock/devicecmd', [
            'sn' => $serialNumber,
            'body' => $body,
        ]);

        IclockTerminal::where('sn', $serialNumber)->update([
            'last_activity' => now(),
        ]);

        // Device dapat mengirim beberapa respons command sekaligus dalam satu POST.
        // Setiap baris memiliki format: ID={id}&Return={code}&CMD={cmd}
        foreach (preg_split('/\r?\n/', trim($body)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            parse_str(str_replace("\t", '&', $line), $result);

            $commandId = $result['ID'] ?? null;
            if ($commandId === null) {
                continue;
            }

            $isSuccess = ((string) ($result['Return'] ?? '1')) === '0';

            IclockTerminalCommand::where('id', (int) $commandId)
                ->where('terminal_sn', $serialNumber)
                ->update([
                    'status' => $isSuccess ? 'done' : 'failed',
                    'return_value' => $line,
                    'executed_at' => now(),
                ]);

            // Jika command hapus berhasil dieksekusi device, hapus juga dari DB kita
            // agar badge di UI (fp✓ / face✓) langsung akurat tanpa menunggu sync berikutnya.
            if ($isSuccess) {
                $cmd = IclockTerminalCommand::find((int) $commandId);
                if ($cmd !== null) {
                    $this->syncDeleteFromAck($serialNumber, $cmd->command);
                    $this->syncUserPullFromAck($serialNumber, $cmd);
                }
            }
        }

        return response('OK')->header('Content-Type', 'text/plain');
    }

    /**
     * Setelah DATA QUERY USERINFO ACK Return=0 diterima, catat waktu sync.
     * Device sudah mengirim semua user data via OPERLOG sebelum ACK ini —
     * sehingga user dengan last_pulled_at < command.created_at sudah tidak ada di device.
     *
     * Setelah DATA UPDATE USERINFO ACK Return=0, user dikonfirmasi ada di mesin —
     * perbarui last_pulled_at agar status di UI menjadi "confirmed_on_device".
     */
    private function syncUserPullFromAck(string $sn, IclockTerminalCommand $cmd): void
    {
        // DATA QUERY USERINFO (full, tanpa PIN) → set last_user_sync_at pada terminal.
        // Per-PIN query (DATA QUERY USERINFO PIN=x) TIDAK boleh update last_user_sync_at
        // karena hanya satu user yang di-pull — user lain akan salah terdeteksi "removed".
        if (rtrim($cmd->command) === 'DATA QUERY USERINFO'
            || strtoupper(rtrim($cmd->command)) === 'DATA QUERY USERINFO'
        ) {
            IclockTerminal::where('sn', $sn)
                ->update(['last_user_sync_at' => $cmd->created_at]);

            Log::channel('adms')->info('DATA QUERY USERINFO (full) selesai — last_user_sync_at diset', [
                'sn' => $sn,
                'sync_at' => $cmd->created_at,
            ]);

            return;
        }

        // DATA QUERY USERINFO PIN=x (per-PIN) → data user masuk via POST /iclock/cdata
        // (storeUserinfo sudah set last_pulled_at di sana). ACK hanya konfirmasi command diterima.
        if (preg_match('/^DATA QUERY USERINFO\s+PIN=(\S+)/i', $cmd->command, $m)) {
            Log::channel('adms')->info('DATA QUERY USERINFO PIN=' . $m[1] . ' ACK — data masuk via cdata', [
                'sn'  => $sn,
                'pin' => $m[1],
            ]);

            return;
        }

        // DATA UPDATE USERINFO → user berhasil di-push ke mesin, tandai sebagai ada di mesin
        // dan perbarui field yang dikirim agar DB konsisten tanpa perlu Tarik User.
        if (str_starts_with($cmd->command, 'DATA UPDATE USERINFO')) {
            // Format: "DATA UPDATE USERINFO PIN=1\tName=John\tPri=0\tPasswd=\tCard=123\tGrp=1\tVerify=0"
            // Separator setelah prefix adalah spasi, antar-field adalah tab.
            // Strip prefix "DATA UPDATE USERINFO " dulu, lalu split by tab.
            $paramStr = (string) preg_replace('/^DATA\s+UPDATE\s+USERINFO\s+/', '', $cmd->command);
            $fields = [];
            foreach (preg_split('/\t+/', $paramStr) as $token) {
                $token = trim($token);
                if (! str_contains($token, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $token, 2);
                $fields[trim($k)] = trim($v);
            }

            $pin = $fields['PIN'] ?? null;
            if ($pin !== null && $pin !== '') {
                $update = ['last_pulled_at' => now()];

                if (isset($fields['Name']))    { $update['name']       = $fields['Name'];    }
                if (isset($fields['Pri']))     { $update['privileges'] = $fields['Pri'];     }
                if (isset($fields['Passwd']))  { $update['password']   = $fields['Passwd'];  }
                if (isset($fields['Card']))    { $update['card']       = $fields['Card'];    }
                if (isset($fields['Grp']))     { $update['group_id']   = $fields['Grp'];     }
                if (isset($fields['TZ']))      { $update['tz']         = $fields['TZ'];      }
                if (isset($fields['Verify']))  { $update['verify']     = $fields['Verify'];  }
                if (isset($fields['ViceCard'])){ $update['vice_card']  = $fields['ViceCard'];}

                // updateOrCreate: user baru (bukan dari form) juga akan terbuat di DB saat ACK
                IclockUser::updateOrCreate(
                    ['pin' => $pin, 'terminal_sn' => $sn],
                    $update
                );

                Log::channel('adms')->info('DATA UPDATE USERINFO ACK — user diperbarui', [
                    'sn'     => $sn,
                    'pin'    => $pin,
                    'fields' => array_keys($update),
                ]);
            }

            return;
        }

        // DATA UPDATE BIOPHOTO → face berhasil dikirim ke device
        // Set face_sent_at pada user. TIDAK buat stub iclock_biodata —
        // iclock_biodata hanya diisi dari push nyata device (OPERLOG BIODATA).
        if (str_starts_with($cmd->command, 'DATA UPDATE BIOPHOTO')) {
            if (preg_match('/PIN=(\S+)/i', $cmd->command, $m)) {
                $pin = $m[1];

                IclockUser::where('terminal_sn', $sn)
                    ->where('pin', $pin)
                    ->update(['face_sent_at' => now()]);

                Log::channel('adms')->info('DATA UPDATE BIOPHOTO ACK — face photo enrollment berhasil di device', [
                    'sn'  => $sn,
                    'pin' => $pin,
                ]);
            }

            return;
        }

        // DATA UPDATE USERPIC → foto display berhasil masuk ke mesin
        if (str_starts_with($cmd->command, 'DATA UPDATE USERPIC')) {
            if (preg_match('/PIN=(\S+)/i', $cmd->command, $m)) {
                IclockUser::where('terminal_sn', $sn)
                    ->where('pin', $m[1])
                    ->update(['profile_photo_sent_at' => now()]);

                Log::channel('adms')->info('DATA UPDATE USERPIC ACK — foto display berhasil di device', [
                    'sn'  => $sn,
                    'pin' => $m[1],
                ]);
            }

            return;
        }

        // DATA UPDATE BIODATA → face template berhasil masuk ke mesin
        if (str_starts_with($cmd->command, 'DATA UPDATE BIODATA')) {
            if (preg_match('/Pin=(\S+)/i', $cmd->command, $m)) {
                Log::channel('adms')->info('DATA UPDATE BIODATA ACK — face template berhasil di device', [
                    'sn'  => $sn,
                    'pin' => $m[1],
                ]);
            }

            return;
        }

        // DATA UPDATE FINGERTMP → fingerprint template berhasil masuk ke mesin
        if (str_starts_with($cmd->command, 'DATA UPDATE FINGERTMP')) {
            if (preg_match('/PIN=(\S+)/i', $cmd->command, $mPin) && preg_match('/FID=(\S+)/i', $cmd->command, $mFid)) {
                Log::channel('adms')->info('DATA UPDATE FINGERTMP ACK — fingerprint berhasil di device', [
                    'sn'  => $sn,
                    'pin' => $mPin[1],
                    'fid' => $mFid[1],
                ]);
            }
        }
    }

    /**
     * Setelah device mengkonfirmasi command hapus (Return=0), hapus record
     * yang bersangkutan dari DB agar badge fp✓ / face✓ di UI akurat.
     *
     * Format command yang ditangani:
     *   DATA DELETE FINGERTMP PIN={pin}\tFID={fid}
     *   DATA DELETE BIODATA\tPin={pin}\tNo={no}\tType={type}
     */
    private function syncDeleteFromAck(string $sn, string $command): void
    {
        // DATA DELETE FINGERTMP
        if (str_starts_with($command, 'DATA DELETE FINGERTMP')) {
            if (preg_match('/PIN=(\S+)/i', $command, $mPin) && preg_match('/FID=(\S+)/i', $command, $mFid)) {
                IclockFingerprint::where('terminal_sn', $sn)
                    ->where('pin', $mPin[1])
                    ->where('fid', $mFid[1])
                    ->delete();
                Log::channel('adms')->info('ACK delete FINGERTMP', ['sn' => $sn, 'pin' => $mPin[1], 'fid' => $mFid[1]]);
            }

            return;
        }

        // DATA DELETE BIODATA
        if (str_starts_with($command, 'DATA DELETE BIODATA')) {
            $pin  = null;
            $no   = null;
            $type = null;

            if (preg_match('/Pin=(\S+)/i', $command, $m)) {
                $pin = $m[1];
            }
            if (preg_match('/No=(\S+)/i', $command, $m)) {
                $no = (int) $m[1];
            }
            if (preg_match('/Type=(\S+)/i', $command, $m)) {
                $type = (int) $m[1];
            }

            if ($pin !== null) {
                $query = IclockBiodata::where('terminal_sn', $sn)->where('pin', $pin);
                if ($no !== null) {
                    $query->where('no', $no);
                }
                if ($type !== null) {
                    $query->where('type', $type);
                }
                $query->delete();

                // Jika type=1 (sidik jari format baru), hapus juga dari iclock_fingerprint
                if ($type === 1 && $no !== null) {
                    IclockFingerprint::where('terminal_sn', $sn)->where('pin', $pin)->where('fid', $no)->delete();
                }

                Log::channel('adms')->info('ACK delete BIODATA', ['sn' => $sn, 'pin' => $pin, 'no' => $no, 'type' => $type]);
            }
        }
    }
}