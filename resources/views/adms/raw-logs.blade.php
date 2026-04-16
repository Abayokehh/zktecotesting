<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADMS Raw Logs</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">ADMS Raw Logs</h1>
            <p class="text-sm text-slate-500">Semua request dari device ke endpoint iClock.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('adms.raw-logs.clear') }}" onsubmit="return confirm('Hapus semua raw logs?')">
                @csrf
                @method('DELETE')
                <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">Hapus Semua Log</button>
            </form>
            <a href="{{ route('adms.dashboard') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Kembali ke Dashboard</a>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif

    <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <form method="GET" class="grid gap-3 md:grid-cols-[1fr,160px,160px,160px,140px]">
            <select name="sn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Terminal</option>
                @foreach ($terminals as $terminal)
                    <option value="{{ $terminal->sn }}" @selected(request('sn') === $terminal->sn)>{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                @endforeach
            </select>

            <select name="method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Method</option>
                <option value="GET" @selected(request('method') === 'GET')>GET</option>
                <option value="POST" @selected(request('method') === 'POST')>POST</option>
            </select>

            <select name="table" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Table</option>
                @foreach ($tablTypes as $t)
                    <option value="{{ $t }}" @selected(request('table') === $t)>{{ $t }}</option>
                @endforeach
            </select>

            <select name="per_page" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="25"  @selected((string) request('per_page') === '25')>25 / halaman</option>
                <option value="50"  @selected((string) request('per_page', '50') === '50')>50 / halaman</option>
                <option value="100" @selected((string) request('per_page') === '100')>100 / halaman</option>
                <option value="200" @selected((string) request('per_page') === '200')>200 / halaman</option>
            </select>

            <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm text-white">Terapkan</button>
        </form>
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="px-3 py-2">ID</th>
                    <th class="px-3 py-2">Waktu</th>
                    <th class="px-3 py-2">SN</th>
                    <th class="px-3 py-2">IP</th>
                    <th class="px-3 py-2">Method</th>
                    <th class="px-3 py-2">Endpoint</th>
                    <th class="px-3 py-2">Table</th>
                    <th class="px-3 py-2">Parsed</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr class="border-t border-slate-200 align-top hover:bg-slate-50">
                        <td class="px-3 py-2 text-slate-400">{{ $log->id }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs text-slate-500">{{ $log->created_at }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $log->device_sn }}</td>
                        <td class="px-3 py-2 text-xs">{{ $log->device_ip }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded px-1.5 py-0.5 text-xs font-medium {{ $log->http_method === 'POST' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">{{ $log->http_method }}</span>
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $log->endpoint }}</td>
                        <td class="px-3 py-2">
                            @if ($log->table_type)
                                <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-xs text-indigo-700">{{ $log->table_type }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center text-xs">{{ $log->parsed_records }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-400">Belum ada log.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>
</body>
</html>
