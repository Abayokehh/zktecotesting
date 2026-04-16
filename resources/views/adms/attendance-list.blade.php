<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Log Attendance</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">List Log Attendance</h1>
        <div class="flex items-center gap-2">
            @if ($terminals->isNotEmpty())
                <button onclick="openModal('modal-pull-att')" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-medium text-white">Tarik Log</button>
                <button onclick="openModal('modal-clear-att')" class="rounded-lg bg-rose-700 px-4 py-2 text-sm font-medium text-white">Clear Log</button>
            @endif
            <a href="{{ route('adms.users.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Kembali ke Manajemen</a>
        </div>
    </div>

    <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <form method="GET" class="grid gap-3 md:grid-cols-[1fr,1fr,160px,140px]">
            <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Terminal</option>
                @foreach ($terminals as $terminal)
                    <option value="{{ $terminal->sn }}" @selected(request('terminal_sn') === $terminal->sn)>{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                @endforeach
            </select>
            <input name="emp_code" value="{{ request('emp_code') }}" placeholder="Cari EMP Code" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="per_page" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="25" @selected((string) request('per_page') === '25')>25 / halaman</option>
                <option value="50" @selected((string) request('per_page', '50') === '50')>50 / halaman</option>
                <option value="100" @selected((string) request('per_page') === '100')>100 / halaman</option>
            </select>
            <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm text-white">Terapkan</button>
        </form>
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-3 py-2">Emp</th>
                    <th class="px-3 py-2">Punch Time</th>
                    <th class="px-3 py-2">State</th>
                    <th class="px-3 py-2">Verify</th>
                    <th class="px-3 py-2">SN</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr class="border-t border-slate-200">
                        <td class="px-3 py-2 font-mono">{{ $log->emp_code }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ $log->punch_time }}</td>
                        <td class="px-3 py-2">{{ \App\Models\IclockTransaction::PUNCH_STATES[$log->punch_state] ?? $log->punch_state }}</td>
                        <td class="px-3 py-2">{{ \App\Models\IclockTransaction::VERIFY_TYPES[$log->verify_type] ?? $log->verify_type }}</td>
                        <td class="px-3 py-2 font-mono">{{ $log->terminal_sn }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada log attendance.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>

{{-- ===== MODAL TARIK LOG ATTENDANCE ===== --}}
<div id="modal-pull-att" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Tarik Log Attendance</h2>
            <button onclick="closeModal('modal-pull-att')" class="text-xl leading-none text-slate-400 hover:text-slate-700">&#x2715;</button>
        </div>
        <form method="POST" action="{{ route('adms.users.pull-attendance') }}" class="grid gap-3">
            @csrf
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Terminal SN</span>
                <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->sn }}">{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Start Time <span class="text-slate-400">(opsional)</span></span>
                <input name="start_time" placeholder="2026-04-15 00:00:00" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">End Time <span class="text-slate-400">(opsional)</span></span>
                <input name="end_time" placeholder="2026-04-15 23:59:59" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modal-pull-att')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm text-white">Antrekan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL CLEAR LOG ATTENDANCE ===== --}}
<div id="modal-clear-att" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-rose-700">Clear Log Attendance</h2>
            <button onclick="closeModal('modal-clear-att')" class="text-xl leading-none text-slate-400 hover:text-slate-700">&#x2715;</button>
        </div>
        <p class="mb-5 text-sm text-slate-600">
            Semua log attendance di mesin akan dihapus permanen.<br>
            <span class="text-xs text-slate-400">Data yang sudah tersinkron ke database tidak terpengaruh.</span>
        </p>
        <form method="POST" action="{{ route('adms.users.clear-attendance') }}" class="grid gap-3">
            @csrf
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Terminal SN</span>
                <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->sn }}">{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modal-clear-att')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-rose-700 px-4 py-2 text-sm text-white">Ya, Antrekan Clear</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    var el = document.getElementById(id);
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function closeModal(id) {
    var el = document.getElementById(id);
    el.classList.add('hidden');
    el.classList.remove('flex');
}
['modal-pull-att', 'modal-clear-att'].forEach(function (id) {
    document.getElementById(id).addEventListener('click', function (e) {
        if (e.target === this) closeModal(id);
    });
});
</script>
</body>
</html>
