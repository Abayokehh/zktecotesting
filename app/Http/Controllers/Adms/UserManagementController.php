<?php

namespace App\Http\Controllers\Adms;

use App\Http\Controllers\Controller;
use App\Models\IclockBiodata;
use App\Models\IclockFingerprint;
use App\Models\IclockTerminal;
use App\Models\IclockTerminalCommand;
use App\Models\IclockTransaction;
use App\Models\IclockUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /** Nama jari berdasarkan FID ZKTeco (0=kelingking kiri … 9=kelingking kanan) */
    private const FINGER_NAMES = [
        0 => 'Kelingking Kiri',
        1 => 'Jari Manis Kiri',
        2 => 'Jari Tengah Kiri',
        3 => 'Telunjuk Kiri',
        4 => 'Ibu Jari Kiri',
        5 => 'Ibu Jari Kanan',
        6 => 'Telunjuk Kanan',
        7 => 'Jari Tengah Kanan',
        8 => 'Jari Manis Kanan',
        9 => 'Kelingking Kanan',
    ];

    public function index(): View
    {
        $terminals = IclockTerminal::query()->orderBy('sn')->get();

        $devices = $terminals->map(function (IclockTerminal $terminal): IclockTerminal {
            $terminal->is_active = $this->isTerminalActive($terminal);
            return $terminal;
        });

        return view('adms.user-management', [
            'terminals' => $terminals,
            'devices' => $devices,
        ]);
    }

    public function storeDevice(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'sn' => ['required', 'string', 'max:255', Rule::unique('iclock_terminal', 'sn')],
            'alias' => ['nullable', 'string', 'max:255'],
            'terminal_tz' => ['required', 'integer', Rule::in([0, 7, 8, 9])],
            'heartbeat' => ['required', 'integer', 'min:5', 'max:300'],
            'realtime' => ['required', 'in:0,1'],
            'request_delay' => ['required', 'integer', 'min:1', 'max:60'],
            'transfer_interval' => ['required', 'integer', 'min:1', 'max:60'],
            'state' => ['nullable', 'in:0,1'],
            'is_approved' => ['sometimes', 'in:0,1'],
        ]);

        IclockTerminal::create([
            'sn' => trim((string) $payload['sn']),
            'alias' => trim((string) ($payload['alias'] ?? 'Auto add')),
            'terminal_tz' => (int) $payload['terminal_tz'],
            'heartbeat' => (int) $payload['heartbeat'],
            'realtime' => (int) $payload['realtime'],
            'request_delay' => (int) $payload['request_delay'],
            'transfer_interval' => (int) $payload['transfer_interval'],
            'state' => (int) ($payload['state'] ?? 1),
            'is_approved' => (bool) ($payload['is_approved'] ?? false),
            'is_attendance' => true,
            'transfer_time' => '00:00;23:59',
            'last_activity' => null,
        ]);

        return back()->with('status', 'Device berhasil ditambahkan.');
    }

    public function updateDevice(Request $request, IclockTerminal $device): RedirectResponse
    {
        $payload = $request->validate([
            'sn' => ['required', 'string', 'max:255', Rule::unique('iclock_terminal', 'sn')->ignore($device->id)],
            'alias' => ['nullable', 'string', 'max:255'],
            'terminal_tz' => ['required', 'integer', Rule::in([0, 7, 8, 9])],
            'heartbeat' => ['required', 'integer', 'min:5', 'max:300'],
            'realtime' => ['required', 'in:0,1'],
            'request_delay' => ['required', 'integer', 'min:1', 'max:60'],
            'transfer_interval' => ['required', 'integer', 'min:1', 'max:60'],
            'state' => ['required', 'in:0,1'],
            'is_approved' => ['sometimes', 'in:0,1'],
        ]);

        $device->fill([
            'sn' => trim((string) $payload['sn']),
            'alias' => trim((string) ($payload['alias'] ?? 'Auto add')),
            'terminal_tz' => (int) $payload['terminal_tz'],
            'heartbeat' => (int) $payload['heartbeat'],
            'realtime' => (int) $payload['realtime'],
            'request_delay' => (int) $payload['request_delay'],
            'transfer_interval' => (int) $payload['transfer_interval'],
            'state' => (int) $payload['state'],
            'is_approved' => (bool) ($payload['is_approved'] ?? false),
        ]);
        $device->save();

        return back()->with('status', 'Data device berhasil diperbarui.');
    }

    public function userList(Request $request): View
    {
        $perPage = (int) $request->integer('per_page', 25);
        if (! in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $users = IclockUser::query()
            ->when(
                $request->filled('terminal_sn'),
                fn ($query) => $query->where('terminal_sn', (string) $request->string('terminal_sn'))
            )
            ->orderByRaw('terminal_sn ASC, CAST(pin AS INTEGER) ASC')
            ->paginate($perPage)
            ->withQueryString();

        // Ambil last_user_sync_at per terminal: ["sn" => Carbon|null]
        $syncTimes = IclockTerminal::query()
            ->get(['sn', 'last_user_sync_at'])
            ->keyBy('sn')
            ->map(fn ($t) => $t->last_user_sync_at)
            ->all();

        // Status tiap user berdasarkan sinkronisasi:
        // - "not_synced"          : belum pernah ada DATA QUERY USERINFO berhasil
        // - "confirmed_on_device" : last_pulled_at >= last_user_sync_at → ada di device saat sync terakhir
        // - "removed_from_device" : last_pulled_at < last_user_sync_at → tidak muncul saat sync terakhir
        // - "deleted_pending"     : ada command DATA DELETE USERINFO yang lebih baru dari sync terakhir (pending/sent)
        // - "deleted_done"        : ada command DATA DELETE USERINFO yang lebih baru dari sync terakhir (done)
        $syncStatuses = [];
        foreach ($users as $user) {
            $key = $user->terminal_sn . '|' . $user->pin;
            $syncAt = $syncTimes[$user->terminal_sn] ?? null;

            if ($syncAt === null) {
                $syncStatuses[$key] = 'not_synced';
            } elseif ($user->last_pulled_at !== null && $user->last_pulled_at >= $syncAt) {
                $syncStatuses[$key] = 'confirmed_on_device';
            } else {
                $syncStatuses[$key] = 'removed_from_device';
            }
        }

        // Override: jika ada command DELETE USERINFO lebih baru dari last_user_sync_at,
        // tampilkan sebagai "deleted_pending" atau "deleted_done" agar admin tahu status command.
        IclockTerminalCommand::query()
            ->where('command', 'like', 'DATA DELETE USERINFO%')
            ->whereIn('status', ['pending', 'sent', 'done'])
            ->latest('id')
            ->get(['id', 'terminal_sn', 'command', 'status', 'created_at'])
            ->each(function (IclockTerminalCommand $cmd) use (&$syncStatuses, $syncTimes): void {
                if (! preg_match('/PIN=(\S+)/i', $cmd->command, $m)) {
                    return;
                }
                $key = $cmd->terminal_sn . '|' . $m[1];
                $syncAt = $syncTimes[$cmd->terminal_sn] ?? null;
                // Hanya override jika command delete lebih baru dari sync terakhir
                if ($syncAt === null || $cmd->created_at > $syncAt) {
                    $syncStatuses[$key] = $cmd->status === 'done' ? 'deleted_done' : 'deleted_pending';
                }
            });

        // Hitung jumlah sidik jari per user: ["sn|pin" => count]
        $fingerprintCounts = IclockFingerprint::query()
            ->selectRaw('terminal_sn, pin, COUNT(*) as total')
            ->groupBy('terminal_sn', 'pin')
            ->get()
            ->keyBy(fn ($row) => $row->terminal_sn . '|' . $row->pin)
            ->map(fn ($row) => (int) $row->total)
            ->all();

        // Deteksi template wajah NYATA dari device (BIODATA Type=9, tmp berisi data):
        // ["sn|pin" => true]
        $faceSet = IclockBiodata::query()
            ->where('type', 9)
            ->where('tmp', '!=', '')
            ->get(['terminal_sn', 'pin'])
            ->keyBy(fn ($row) => $row->terminal_sn . '|' . $row->pin)
            ->map(fn () => true)
            ->all();

        return view('adms.user-list', [
            'users' => $users,
            'terminals' => IclockTerminal::query()->orderBy('sn')->get(),
            'syncStatuses' => $syncStatuses,
            'fingerprintCounts' => $fingerprintCounts,
            'faceSet' => $faceSet,
        ]);
    }

    public function attendanceList(Request $request): View
    {
        $perPage = (int) $request->integer('per_page', 50);
        if (! in_array($perPage, [25, 50, 100], true)) {
            $perPage = 50;
        }

        $logs = IclockTransaction::query()
            ->when(
                $request->filled('terminal_sn'),
                fn ($query) => $query->where('terminal_sn', (string) $request->string('terminal_sn'))
            )
            ->when(
                $request->filled('emp_code'),
                fn ($query) => $query->where('emp_code', 'like', '%'.(string) $request->string('emp_code').'%')
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('adms.attendance-list', [
            'logs' => $logs,
            'terminals' => IclockTerminal::query()->orderBy('sn')->get(),
        ]);
    }

    public function commandList(Request $request): View
    {
        $perPage = (int) $request->integer('per_page', 50);
        if (! in_array($perPage, [25, 50, 100], true)) {
            $perPage = 50;
        }

        $type = (string) $request->string('type');
        $commands = IclockTerminalCommand::query()
            ->when(
                $request->filled('terminal_sn'),
                fn ($query) => $query->where('terminal_sn', (string) $request->string('terminal_sn'))
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', (string) $request->string('status'))
            )
            ->when($type !== '', fn ($query) => $this->applyCommandTypeFilter($query, $type))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $commands->getCollection()->transform(function (IclockTerminalCommand $command) {
            $command->command_type = $this->detectCommandType($command->command);
            return $command;
        });

        return view('adms.command-list', [
            'commands' => $commands,
            'terminals' => IclockTerminal::query()->orderBy('sn')->get(),
            'types' => [
                'user_add_update' => 'Tambah/Update User',
                'user_delete' => 'Hapus User',
                'biometric_photo' => 'Upload Foto Biometrik',
                'profile_photo' => 'Upload Foto Profil',
                'fingertmp'         => 'Upload Template Sidik Jari',
                'biodata_template'  => 'Upload Template Wajah/Palm',
                'enroll_fingerprint' => 'Enroll Sidik Jari',
                'enroll_face'        => 'Enroll Wajah',
                'pull_user'         => 'Tarik Data User',
                'pull_attendance' => 'Tarik Log Attendance',
                'clear_attendance' => 'Clear Log Attendance',
                'sync_time' => 'Sinkron Waktu',
            ],
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'privilege' => ['required', 'in:0,14'],
            'password' => ['nullable', 'string', 'max:64'],
            'card' => ['nullable', 'string', 'max:64'],
            'group_id' => ['nullable', 'string', 'max:32'],
            'verify' => ['nullable', 'string', 'max:16'],
        ]);

        // Simpan ke DB terlebih dahulu dengan last_pulled_at=null (belum dikonfirmasi di mesin).
        // Setelah ACK Return=0, last_pulled_at akan diisi otomatis.
        IclockUser::updateOrCreate(
            ['pin' => $this->sanitizeValue($payload['pin']), 'terminal_sn' => $payload['terminal_sn']],
            [
                'name'       => $payload['name'],
                'privileges' => $payload['privilege'],
                'password'   => $payload['password'] ?? '',
                'card'       => $payload['card'] ?? '',
                'group_id'   => $payload['group_id'] ?? '1',
                'verify'     => $payload['verify'] ?? '0',
                'last_pulled_at' => null,
            ],
        );

        $command = $this->buildUserInfoCommand($payload);
        $id = $this->queueCommand($payload['terminal_sn'], $command);

        return back()->with('status', "Tambah user diantrekan. Command ID: {$id}");
    }

    public function updateUser(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'privilege' => ['required', 'in:0,14'],
            'password' => ['nullable', 'string', 'max:64'],
            'card' => ['nullable', 'string', 'max:64'],
            'group_id' => ['nullable', 'string', 'max:32'],
            'verify' => ['nullable', 'string', 'max:16'],
        ]);

        // Update DB sekarang (last_pulled_at=null agar status "not_synced" hingga ACK kembali)
        IclockUser::updateOrCreate(
            ['pin' => $this->sanitizeValue($payload['pin']), 'terminal_sn' => $payload['terminal_sn']],
            [
                'name'       => $payload['name'],
                'privileges' => $payload['privilege'],
                'password'   => $payload['password'] ?? '',
                'card'       => $payload['card'] ?? '',
                'group_id'   => $payload['group_id'] ?? '1',
                'verify'     => $payload['verify'] ?? '0',
                'last_pulled_at' => null,
            ],
        );

        $command = $this->buildUserInfoCommand($payload);
        $id = $this->queueCommand($payload['terminal_sn'], $command);

        return back()->with('status', "Update user diantrekan. Command ID: {$id}");
    }

    public function deleteUser(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin'         => ['required', 'string', 'max:64'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);
        $sn  = $payload['terminal_sn'];

        // 1. Backup: tarik data user + fingerprint terbaru dari device terlebih dahulu
        //    Device memproses command sesuai urutan antrean, sinkronisasi terjadi sebelum penghapusan.
        $queryId  = $this->queueCommand($sn, 'DATA QUERY USERINFO');

        // 2. Hapus user dari device
        $deleteId = $this->queueCommand($sn, "DATA DELETE USERINFO PIN={$pin}");

        return back()->with('status', "Backup + hapus user diantrekan. Query ID: {$queryId}, Delete ID: {$deleteId}");
    }

    public function uploadBiometricPhoto(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:64'],
            'photo' => ['required', 'image', 'max:4096'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);
        $sn = $payload['terminal_sn'];

        // Simpan file agar reaktivasi dapat mengirimnya kembali nanti
        $storagePath = "adms/biophoto/{$sn}/{$pin}.jpg";
        Storage::disk('local')->put($storagePath, file_get_contents($request->file('photo')->getRealPath()));
        IclockUser::where('pin', $pin)->where('terminal_sn', $sn)
            ->update(['biometric_photo_path' => $storagePath]);

        $base64 = base64_encode(Storage::disk('local')->get($storagePath));
        $size = strlen($base64);

        // Format terbukti berhasil: PIN \t Type=9 \t Size=<b64_size> \t Content=<base64_jpeg>
        $command = "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$size}\tContent={$base64}";
        $id = $this->queueCommand($sn, $command);

        return back()->with('status', "Upload foto biometrik (BIOPHOTO) diantrekan. Command ID: {$id}");
    }

    public function uploadProfilePhoto(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:64'],
            'photo' => ['required', 'image', 'max:4096'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);
        $sn = $payload['terminal_sn'];

        // Simpan file agar reaktivasi dapat mengirimnya kembali nanti
        $storagePath = "adms/userpic/{$sn}/{$pin}.jpg";
        Storage::disk('local')->put($storagePath, file_get_contents($request->file('photo')->getRealPath()));
        IclockUser::where('pin', $pin)->where('terminal_sn', $sn)
            ->update(['profile_photo_path' => $storagePath]);

        $base64 = base64_encode(Storage::disk('local')->get($storagePath));
        $size = strlen($base64);

        $command = "DATA UPDATE USERPIC PIN={$pin}\tSize={$size}\tContent={$base64}";
        $id = $this->queueCommand($sn, $command);

        return back()->with('status', "Upload foto profile diantrekan. Command ID: {$id}");
    }

    public function resendBiometricPhoto(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin'         => ['required', 'string', 'max:64'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);
        $sn  = $payload['terminal_sn'];

        $user = IclockUser::where('pin', $pin)->where('terminal_sn', $sn)->firstOrFail();

        if (! $user->biometric_photo_path || ! Storage::disk('local')->exists($user->biometric_photo_path)) {
            return back()->with('error', "Tidak ada foto biometrik tersimpan untuk PIN={$pin}. Upload foto baru terlebih dahulu.");
        }

        $base64 = base64_encode(Storage::disk('local')->get($user->biometric_photo_path));
        $size   = strlen($base64);
        $id     = $this->queueCommand($sn, "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$size}\tContent={$base64}");

        return back()->with('status', "Re-send BIOPHOTO PIN={$pin} diantrekan. Command ID: {$id}");
    }

    public function resendProfilePhoto(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin'         => ['required', 'string', 'max:64'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);
        $sn  = $payload['terminal_sn'];

        $user = IclockUser::where('pin', $pin)->where('terminal_sn', $sn)->firstOrFail();

        if (! $user->profile_photo_path || ! Storage::disk('local')->exists($user->profile_photo_path)) {
            return back()->with('error', "Tidak ada foto profil tersimpan untuk PIN={$pin}. Upload foto baru terlebih dahulu.");
        }

        $base64 = base64_encode(Storage::disk('local')->get($user->profile_photo_path));
        $size   = strlen($base64);
        $id     = $this->queueCommand($sn, "DATA UPDATE USERPIC PIN={$pin}\tSize={$size}\tContent={$base64}");

        return back()->with('status', "Re-send USERPIC PIN={$pin} diantrekan. Command ID: {$id}");
    }

    public function reactivateUser(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:64'],
        ]);

        $sn = $payload['terminal_sn'];
        $pin = $payload['pin'];

        $user = IclockUser::where('pin', $pin)->where('terminal_sn', $sn)->firstOrFail();
        $ids = [];

        // 1. Kirim ulang info user
        $userCommand = $this->buildUserInfoCommand([
            'pin' => $user->pin,
            'name' => $user->name,
            'privilege' => $user->privileges,
            'password' => $user->password,
            'card' => $user->card,
            'group_id' => $user->group_id,
            'verify' => $user->verify,
        ]);
        $ids[] = $this->queueCommand($sn, $userCommand);

        // 2. Kirim ulang template sidik jari (dari data sinkronisasi OPERLOG)
        IclockFingerprint::where('pin', $pin)
            ->where('terminal_sn', $sn)
            ->get()
            ->each(function (IclockFingerprint $fp) use ($sn, $pin, &$ids): void {
                if ((string) $fp->tmp === '') {
                    return;
                }
                $size = strlen((string) $fp->tmp);
                $ids[] = $this->queueCommand(
                    $sn,
                    "DATA UPDATE FINGERTMP PIN={$pin}\tFID={$fp->fid}\tSize={$size}\tTMP={$fp->tmp}"
                );
            });

        // 3. Kirim ulang template BIODATA wajah/palm (tersimpan dari push BIODATA device)
        IclockBiodata::where('pin', $pin)
            ->where('terminal_sn', $sn)
            ->get()
            ->each(function (IclockBiodata $bd) use ($sn, $pin, &$ids): void {
                if ((string) $bd->tmp === '') {
                    return;
                }
                $ids[] = $this->queueCommand(
                    $sn,
                    "DATA UPDATE BIODATA PIN={$pin}\tNo={$bd->no}\tIndex={$bd->index}\tValid={$bd->valid}\tDuress={$bd->duress}\tType={$bd->type}\tMajorVer={$bd->major_ver}\tMinorVer={$bd->minor_ver}\tFormat={$bd->format}\tTmp={$bd->tmp}"
                );
            });

        // 4. Kirim ulang foto biometrik wajah
        if ($user->biometric_photo_path && Storage::disk('local')->exists($user->biometric_photo_path)) {
            $base64 = base64_encode((string) Storage::disk('local')->get($user->biometric_photo_path));
            $size = strlen($base64);
            $ids[] = $this->queueCommand($sn, "DATA UPDATE BIOPHOTO PIN={$pin}\tType=9\tSize={$size}\tContent={$base64}");
        }

        // 5. Kirim ulang foto profil
        if ($user->profile_photo_path && Storage::disk('local')->exists($user->profile_photo_path)) {
            $base64 = base64_encode((string) Storage::disk('local')->get($user->profile_photo_path));
            $size = strlen($base64);
            $ids[] = $this->queueCommand($sn, "DATA UPDATE USERPIC PIN={$pin}\tSize={$size}\tContent={$base64}");
        }

        $count = count($ids);

        return back()->with('status', "Reaktivasi user PIN={$pin} diantrekan: {$count} command (ID: " . implode(', ', $ids) . ')');
    }

    public function syncUser(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin'         => ['required', 'string', 'max:64'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);
        $id  = $this->queueCommand($payload['terminal_sn'], "DATA QUERY USERINFO PIN={$pin}");

        return back()->with('status', "Sync user PIN={$pin} diantrekan. Command ID: {$id}");
    }

    public function pullUsers(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
        ]);

        $id = $this->queueCommand($payload['terminal_sn'], 'DATA QUERY USERINFO');

        return back()->with('status', "Tarik data user diantrekan. Command ID: {$id}");
    }

    public function pullAttendanceLogs(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'start_time' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'end_time' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);

        $command = 'DATA QUERY ATTLOG';

        $hasStart = !empty($payload['start_time']);
        $hasEnd = !empty($payload['end_time']);

        if ($hasStart && $hasEnd) {
            $start = $this->sanitizeValue((string) $payload['start_time']);
            $end = $this->sanitizeValue((string) $payload['end_time']);
            $command .= "\tStartTime={$start}\tEndTime={$end}";
        }

        $id = $this->queueCommand($payload['terminal_sn'], $command);

        return back()->with('status', "Tarik log attendance diantrekan. Command ID: {$id}");
    }

    public function clearAttendanceLogs(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
        ]);

        $id = $this->queueCommand($payload['terminal_sn'], 'CLEAR DATA ATTLOG');

        return back()->with('status', "Clear log attendance diantrekan. Command ID: {$id}");
    }

    public function enrollFingerprint(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin'         => ['required', 'string', 'max:64'],
            'fid'         => ['required', 'integer', 'min:0', 'max:9'],
        ]);

        $pin    = $this->sanitizeValue($payload['pin']);
        $fid    = (int) $payload['fid'];
        $finger = self::FINGER_NAMES[$fid] ?? "Jari {$fid}";

        // Hapus template lama di slot yang sama terlebih dahulu agar tidak terjadi
        // error "Duplicate fingerprint" (Return=5) dari device saat enroll ulang.
        // Device generasi baru (BIODATA Type=1) dan lama (FINGERTMP) keduanya dihapus.
        $this->queueCommand($payload['terminal_sn'], "DATA DELETE BIODATA\tPin={$pin}\tNo={$fid}\tType=1");
        $this->queueCommand($payload['terminal_sn'], "DATA DELETE FINGERTMP\tPIN={$pin}\tFID={$fid}");

        $id = $this->queueCommand($payload['terminal_sn'], "ENROLL_FP\tPIN={$pin}\tFID={$fid}\tRETRY=3\tOVERWRITE=1");

        return back()->with('status', "Enroll sidik jari ({$finger}) untuk PIN={$pin} diantrekan (hapus lama → enroll). Command ID: {$id}");
    }

    public function enrollFace(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
            'pin'         => ['required', 'string', 'max:64'],
        ]);

        $pin = $this->sanitizeValue($payload['pin']);

        // Hapus template wajah lama (Type=9) sebelum enroll ulang
        $this->queueCommand($payload['terminal_sn'], "DATA DELETE BIODATA\tPin={$pin}\tNo=0\tType=9");

        $id  = $this->queueCommand($payload['terminal_sn'], "ENROLL_BIO\tTYPE=9\tPIN={$pin}\tCardNo=\tRETRY=3\tOVERWRITE=1");

        return back()->with('status', "Enroll wajah untuk PIN={$pin} diantrekan (hapus lama → enroll). Command ID: {$id}");
    }

    public function syncTime(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'terminal_sn' => ['required', 'string', 'max:255'],
        ]);

        $terminal = IclockTerminal::query()->where('sn', $payload['terminal_sn'])->first();
        $tzOffset = (int) ($terminal?->terminal_tz ?? 7);
        $serverTime = now()->setTimezone($this->timezoneName($tzOffset))->format('Y-m-d H:i:s');

        $timezoneId = $this->queueCommand($payload['terminal_sn'], "SET OPTION TimeZone={$tzOffset}");
        $dateTimeId = $this->queueCommand($payload['terminal_sn'], "SET OPTION DateTime={$serverTime}");

        return back()->with('status', "Sinkron waktu diantrekan. Command ID: {$timezoneId}, {$dateTimeId}");
    }

    private function buildUserInfoCommand(array $payload): string
    {
        $pin = $this->sanitizeValue((string) $payload['pin']);
        $name = $this->sanitizeValue((string) $payload['name']);
        $privilege = $this->sanitizeValue((string) $payload['privilege']);
        $password = $this->sanitizeValue((string) ($payload['password'] ?? ''));
        $card = $this->sanitizeValue((string) ($payload['card'] ?? ''));
        $groupId = $this->sanitizeValue((string) ($payload['group_id'] ?? '1'));
        $verify = $this->sanitizeValue((string) ($payload['verify'] ?? '0'));

        return "DATA UPDATE USERINFO PIN={$pin}\tName={$name}\tPri={$privilege}\tPasswd={$password}\tCard={$card}\t\tGrp={$groupId}\tVerify={$verify}";
    }

    private function queueCommand(string $terminalSn, string $command): int
    {
        $row = IclockTerminalCommand::create([
            'terminal_sn' => $terminalSn,
            'command' => $command,
        ]);

        return (int) $row->id;
    }

    private function sanitizeValue(string $value): string
    {
        return str_replace(["\r", "\n", "\t"], ' ', trim($value));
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

    private function applyCommandTypeFilter($query, string $type)
    {
        return match ($type) {
            'user_add_update' => $query->where('command', 'like', 'DATA UPDATE USERINFO%'),
            'user_delete' => $query->where('command', 'like', 'DATA DELETE USERINFO%'),
            'biometric_photo' => $query->where('command', 'like', 'DATA UPDATE BIOPHOTO%'),
            'profile_photo' => $query->where('command', 'like', 'DATA UPDATE USERPIC%'),
            'fingertmp' => $query->where('command', 'like', 'DATA UPDATE FINGERTMP%'),
            'biodata_template' => $query->where('command', 'like', 'DATA UPDATE BIODATA%'),
            'delete_fingerprint' => $query->where('command', 'like', 'DATA DELETE FINGERTMP%')->orWhere('command', 'like', 'DATA DELETE BIODATA%'),
            'enroll_fingerprint' => $query->where('command', 'like', 'ENROLL_FP%'),
            'enroll_face' => $query->where('command', 'like', 'ENROLL_BIO%'),
            'pull_user' => $query->where('command', 'like', 'DATA QUERY USERINFO%'),
            'pull_attendance' => $query->where('command', 'like', 'DATA QUERY ATTLOG%'),
            'clear_attendance' => $query->where('command', 'like', 'CLEAR DATA ATTLOG%'),
            'sync_time' => $query->where(function ($subQuery): void {
                $subQuery->where('command', 'like', 'SET OPTION TimeZone%')
                    ->orWhere('command', 'like', 'SET OPTION DateTime%');
            }),
            default => $query,
        };
    }

    private function detectCommandType(string $command): string
    {
        $normalized = strtoupper(trim($command));

        return match (true) {
            str_starts_with($normalized, 'DATA UPDATE USERINFO') => 'Tambah/Update User',
            str_starts_with($normalized, 'DATA DELETE USERINFO') => 'Hapus User',
            str_starts_with($normalized, 'DATA UPDATE BIOPHOTO') => 'Upload Foto Biometrik',
            str_starts_with($normalized, 'DATA UPDATE USERPIC') => 'Upload Foto Profil',
            str_starts_with($normalized, 'DATA UPDATE FINGERTMP') => 'Upload Template Sidik Jari',
            str_starts_with($normalized, 'DATA UPDATE BIODATA')   => 'Upload Template Wajah/Palm',
            str_starts_with($normalized, 'DATA DELETE FINGERTMP') => 'Hapus Template Sidik Jari',
            str_starts_with($normalized, 'DATA DELETE BIODATA')   => 'Hapus Template Biometrik',
            str_starts_with($normalized, 'ENROLL_FP')            => 'Enroll Sidik Jari',
            str_starts_with($normalized, 'ENROLL_BIO')            => 'Enroll Wajah',
            str_starts_with($normalized, 'DATA QUERY USERINFO')   => 'Tarik Data User',
            str_starts_with($normalized, 'DATA QUERY ATTLOG') => 'Tarik Log Attendance',
            str_starts_with($normalized, 'CLEAR DATA ATTLOG') => 'Clear Log Attendance',
            str_starts_with($normalized, 'SET OPTION TIMEZONE'), str_starts_with($normalized, 'SET OPTION DATETIME') => 'Sinkron Waktu',
            default => 'Lainnya',
        };
    }

    private function isTerminalActive(IclockTerminal $terminal): bool
    {
        if ((int) $terminal->state !== 1) {
            return false;
        }

        if ($terminal->last_activity === null) {
            return false;
        }

        $heartbeat = max((int) $terminal->heartbeat, 1);
        $windowSeconds = max($heartbeat * 2, 120);

        return $terminal->last_activity->greaterThanOrEqualTo(now()->subSeconds($windowSeconds));
    }
}
