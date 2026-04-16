<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="30">
    <title>Manajemen User ADMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">Manajemen User ZKTeco</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('adms.users.list') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white">List User</a>
            <a href="{{ route('adms.attendance.list') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white">List Attendance</a>
            <a href="{{ route('adms.commands.list') }}" class="rounded-lg bg-violet-700 px-4 py-2 text-sm font-medium text-white">List Command</a>
            <a href="{{ route('adms.raw-logs') }}" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white">Raw Logs</a>
            <a href="{{ route('adms.dashboard') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Kembali ke Dashboard</a>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <div class="font-medium">Ada data yang belum valid:</div>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $hasTerminals = $terminals->isNotEmpty();
        $device = $devices->first();
    @endphp

    @if (! $hasTerminals)
        <div class="mb-8 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Belum ada terminal terdaftar. Hubungkan mesin dulu agar terminal SN tersedia.
        </div>
    @endif

    {{-- Form Device: berfungsi sebagai Add jika belum ada, Update jika sudah ada --}}
    <section class="mb-8 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="mb-5 flex items-center justify-between gap-2">
            <h2 class="text-xl font-semibold">{{ $device ? 'Pengaturan Device' : 'Daftarkan Device' }}</h2>
            @if ($device)
                <div class="flex items-center gap-2">
                    @if ($device->is_active)
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-700">● Online</span>
                    @else
                        <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-medium text-rose-700">● Offline</span>
                    @endif
                    <span class="text-xs text-slate-400">Last activity: {{ $device->last_activity ?? '-' }}</span>
                </div>
            @endif
        </div>

        @if ($device)
            <form method="POST" action="{{ route('adms.devices.update', $device->id) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                @method('PUT')
        @else
            <form method="POST" action="{{ route('adms.devices.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
        @endif

            {{-- SN + Alias --}}
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Serial Number (SN) <span class="text-rose-500">*</span></span>
                <input name="sn" value="{{ $device?->sn }}" placeholder="Contoh: ABCD1234567890" @readonly($device !== null)
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-400 {{ $device ? 'bg-slate-50 text-slate-500' : '' }}" required>
                @if ($device)
                    <span class="mt-1 block text-xs text-slate-400">SN tidak dapat diubah</span>
                @endif
            </label>
            <label class="text-sm lg:col-span-2">
                <span class="mb-1 block font-medium text-slate-700">Alias / Nama Device</span>
                <input name="alias" value="{{ $device?->alias ?? 'Auto add' }}" placeholder="Contoh: Pintu Depan"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-400">
            </label>

            {{-- Timezone + Heartbeat + Realtime --}}
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Timezone</span>
                <select name="terminal_tz" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400">
                    <option value="7" @selected((int) ($device?->terminal_tz ?? 7) === 7)>WIB (UTC+7)</option>
                    <option value="8" @selected((int) ($device?->terminal_tz) === 8)>WITA / Singapore (UTC+8)</option>
                    <option value="9" @selected((int) ($device?->terminal_tz) === 9)>WIT / Japan (UTC+9)</option>
                    <option value="0" @selected((int) ($device?->terminal_tz) === 0)>UTC (0)</option>
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Heartbeat / Delay (detik)</span>
                <input type="number" name="heartbeat" min="5" max="300" value="{{ $device?->heartbeat ?? 30 }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400" required>
                <span class="mt-1 block text-xs text-slate-400">Interval tidur device setelah selesai push data (<code>Delay</code>)</span>
            </label>
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Mode Realtime</span>
                <select name="realtime" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400">
                    <option value="1" @selected((int) ($device?->realtime ?? 1) === 1)>1 — Aktif (polling agresif)</option>
                    <option value="0" @selected((int) ($device?->realtime) === 0)>0 — Nonaktif (pakai Heartbeat)</option>
                </select>
                <span class="mt-1 block text-xs text-slate-400">Realtime=1: device polling setiap Request Delay detik</span>
            </label>

            {{-- Request Delay + Transfer Interval + Status --}}
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Request Delay (detik)</span>
                <input type="number" name="request_delay" min="1" max="60" value="{{ $device?->request_delay ?? 1 }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400" required>
                <span class="mt-1 block text-xs text-slate-400">Interval polling getrequest saat Realtime=1 (<code>RequestDelay</code>)</span>
            </label>
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Transfer Interval (menit)</span>
                <input type="number" name="transfer_interval" min="1" max="60" value="{{ $device?->transfer_interval ?? 1 }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400" required>
                <span class="mt-1 block text-xs text-slate-400">Seberapa sering device push ATTLOG/OPERLOG (<code>TransInterval</code>)</span>
            </label>
            <label class="text-sm">
                <span class="mb-1 block font-medium text-slate-700">Status Device</span>
                <select name="state" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-slate-400">
                    <option value="1" @selected((int) ($device?->state ?? 1) === 1)>Aktif</option>
                    <option value="0" @selected((int) ($device?->state) === 0)>Nonaktif</option>
                </select>
            </label>

            {{-- Approved --}}
            <div class="text-sm flex flex-col justify-end pb-1">
                <span class="mb-2 block font-medium text-slate-700">Approved</span>
                <label class="flex cursor-pointer items-center gap-3">
                    <input type="hidden" name="is_approved" value="0">
                    <input type="checkbox" name="is_approved" value="1" @checked($device?->is_approved)
                        class="h-5 w-5 rounded border-slate-300 accent-slate-800">
                    <span class="text-slate-600">Izinkan device push data ke server</span>
                </label>
            </div>

            {{-- Tombol --}}
            <div class="sm:col-span-2 lg:col-span-3 pt-2 border-t border-slate-100">
                <button type="submit" class="rounded-lg bg-slate-900 px-6 py-2 text-sm font-medium text-white hover:bg-slate-700 transition-colors">
                    {{ $device ? 'Simpan Perubahan' : 'Daftarkan Device' }}
                </button>
            </div>
        </form>
    </section>
    <div class="mb-8 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="mb-4 text-xl font-semibold">Sinkron Waktu Mesin</h2>
        <form method="POST" action="{{ route('adms.users.sync-time') }}" class="grid gap-3 sm:grid-cols-[1fr,220px]">
            @csrf
            <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2" @disabled(! $hasTerminals)>
                @foreach ($terminals as $terminal)
                    <option value="{{ $terminal->sn }}">{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-white" @disabled(! $hasTerminals)>Antrekan Sinkron Waktu</button>
        </form>
    </div>

</div>
</body>
</html>
