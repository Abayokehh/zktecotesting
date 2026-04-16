<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda ADMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="mb-8 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h1 class="text-3xl font-bold">Beranda ZKTeco ADMS</h1>
        <p class="mt-2 text-sm text-slate-600">Gunakan menu manajemen untuk semua proses user, foto, dan log attendance.</p>
        <div class="mt-5">
            <a href="{{ route('adms.users.index') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white">Masuk ke Manajemen User</a>
        </div>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($stats as $label => $value)
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="text-sm uppercase tracking-wide text-slate-500">{{ str_replace('_', ' ', $label) }}</div>
                <div class="mt-2 text-3xl font-semibold">{{ number_format($value) }}</div>
            </div>
        @endforeach
    </div>
</div>
</body>
</html>
