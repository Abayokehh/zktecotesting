<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Command</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">List Command</h1>
        <a href="{{ route('adms.users.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Kembali ke Manajemen</a>
    </div>

    <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <form method="GET" class="grid gap-3 md:grid-cols-[1fr,1fr,1fr,160px,140px]">
            <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Terminal</option>
                @foreach ($terminals as $terminal)
                    <option value="{{ $terminal->sn }}" @selected(request('terminal_sn') === $terminal->sn)>{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                @endforeach
            </select>

            <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Jenis Command</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="sent" @selected(request('status') === 'sent')>Sent</option>
                <option value="done" @selected(request('status') === 'done')>Done</option>
                <option value="failed" @selected(request('status') === 'failed')>Failed</option>
            </select>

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
                    <th class="px-3 py-2">ID</th>
                    <th class="px-3 py-2">SN</th>
                    <th class="px-3 py-2">Jenis</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2">Dibuat</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($commands as $command)
                    <tr class="border-t border-slate-200 align-top">
                        <td class="px-3 py-2">{{ $command->id }}</td>
                        <td class="px-3 py-2 font-mono">{{ $command->terminal_sn }}</td>
                        <td class="px-3 py-2">{{ $command->command_type }}</td>
                        <td class="px-3 py-2">{{ $command->status }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ $command->created_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada command.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $commands->links() }}</div>
    </div>
</div>
</body>
</html>
