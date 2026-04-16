<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List User Mesin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-8">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">List User Mesin</h1>
        <div class="flex items-center gap-2">
            @if ($terminals->isNotEmpty())
                <button onclick="openModal('modal-add')" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white">+ Tambah User</button>
                <button onclick="openModal('modal-pull')" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-medium text-white">Tarik Data User</button>
            @endif
            <a href="{{ route('adms.users.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Kembali ke Manajemen</a>
        </div>
    </div>

    @if (session('status'))
        @php $isPull = str_contains(session('status'), 'diantrekan'); @endphp
        <div id="flash-status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 flex items-center justify-between gap-3">
            <span>{{ session('status') }}</span>
            @if ($isPull)
                <span id="pull-countdown" class="shrink-0 text-xs text-emerald-600">Memuat ulang dalam <span id="pull-secs">5</span> detik…</span>
            @endif
        </div>
        @if ($isPull)
        <script>
            (function () {
                var secs = 5;
                var el = document.getElementById('pull-secs');
                var interval = setInterval(function () {
                    secs--;
                    if (el) el.textContent = secs;
                    if (secs <= 0) { clearInterval(interval); location.reload(); }
                }, 1000);
            })();
        </script>
        @endif
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <div class="font-medium">Terdapat kesalahan:</div>
            <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <form method="GET" class="grid gap-3 md:grid-cols-[1fr,160px,140px]">
            <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Terminal</option>
                @foreach ($terminals as $terminal)
                    <option value="{{ $terminal->sn }}" @selected(request('terminal_sn') === $terminal->sn)>{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                @endforeach
            </select>
            <select name="per_page" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="25" @selected((string) request('per_page', '25') === '25')>25 / halaman</option>
                <option value="50" @selected((string) request('per_page') === '50')>50 / halaman</option>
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
                    <th class="px-3 py-2">PIN</th>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Hak Akses</th>
                    <th class="px-3 py-2">Card</th>
                    <th class="px-3 py-2">SN</th>
                    <th class="px-3 py-2">Diperbarui</th>
                    <th class="px-3 py-2">Status Mesin</th>
                    <th class="px-3 py-2">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    <tr class="border-t border-slate-200 hover:bg-slate-50">
                        <td class="px-3 py-2 font-mono">{{ $user->pin }}</td>
                        <td class="px-3 py-2">{{ $user->name }}</td>
                        <td class="px-3 py-2">{{ $user->privileges }}</td>
                        <td class="px-3 py-2 font-mono">{{ $user->card }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $user->terminal_sn }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs text-slate-500">{{ $user->updated_at }}</td>
                        <td class="px-3 py-2">
                            @php $syncStatus = $syncStatuses[$user->terminal_sn.'|'.$user->pin] ?? 'not_synced'; @endphp
                            @if ($syncStatus === 'confirmed_on_device')
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">✓ Di Mesin</span>
                            @elseif ($syncStatus === 'removed_from_device')
                                <span class="inline-flex items-center gap-1 rounded-full bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-700">⚠ Tidak di Mesin</span>
                            @elseif ($syncStatus === 'deleted_done')
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-700">✕ Dihapus</span>
                            @elseif ($syncStatus === 'deleted_pending')
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">⏳ Pending Hapus</span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">— Belum Sync</span>
                            @endif
                            @php $fpCount = $fingerprintCounts[$user->terminal_sn.'|'.$user->pin] ?? 0; @endphp
                            <div class="mt-1 flex flex-wrap gap-1">
                                @php
                                    $faceOnDevice = $faceSet[$user->terminal_sn.'|'.$user->pin] ?? false;
                                    $faceSent     = (bool) $user->face_sent_at;
                                    $hasBioFile   = (bool) $user->biometric_photo_path;
                                @endphp
                                @if ($faceOnDevice)
                                    @if ($hasBioFile)
                                        <form method="POST" action="{{ route('adms.users.resend-biometric-photo') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="terminal_sn" value="{{ $user->terminal_sn }}">
                                            <input type="hidden" name="pin" value="{{ $user->pin }}">
                                            <button type="submit" title="Face template ada di device (dari push BIODATA). Foto ada di server. Klik untuk kirim ulang BIOPHOTO."
                                                class="rounded bg-indigo-100 px-1.5 py-0.5 text-xs text-indigo-700 hover:bg-indigo-200 cursor-pointer">face✓⟳</button>
                                        </form>
                                    @else
                                        <span title="Face template ada di device (dari push BIODATA). Tidak ada foto di server."
                                            class="rounded bg-indigo-100 px-1.5 py-0.5 text-xs text-indigo-600">face✓</span>
                                    @endif
                                @elseif ($faceSent)
                                    @if ($hasBioFile)
                                        <form method="POST" action="{{ route('adms.users.resend-biometric-photo') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="terminal_sn" value="{{ $user->terminal_sn }}">
                                            <input type="hidden" name="pin" value="{{ $user->pin }}">
                                            <button type="submit" title="BIOPHOTO dikirim {{ $user->face_sent_at }} — belum ada konfirmasi template dari device. Klik kirim ulang."
                                                class="rounded bg-violet-100 px-1.5 py-0.5 text-xs text-violet-700 hover:bg-violet-200 cursor-pointer">face~⟳</button>
                                        </form>
                                    @else
                                        <span title="BIOPHOTO pernah dikirim tapi foto tidak ada di server (tidak bisa kirim ulang)."
                                            class="rounded bg-violet-100 px-1.5 py-0.5 text-xs text-violet-500">face~</span>
                                    @endif
                                @elseif ($hasBioFile)
                                    <form method="POST" action="{{ route('adms.users.resend-biometric-photo') }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="terminal_sn" value="{{ $user->terminal_sn }}">
                                        <input type="hidden" name="pin" value="{{ $user->pin }}">
                                        <button type="submit" title="Foto biometrik ada di server tapi belum/tidak di device. Klik untuk kirim."
                                            class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-700 hover:bg-amber-200 cursor-pointer">face✗⟳</button>
                                    </form>
                                @endif

                                @if ($user->profile_photo_path)
                                    @if ($user->profile_photo_sent_at)
                                        <form method="POST" action="{{ route('adms.users.resend-profile-photo') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="terminal_sn" value="{{ $user->terminal_sn }}">
                                            <input type="hidden" name="pin" value="{{ $user->pin }}">
                                            <button type="submit" title="Foto profil di mesin ({{ $user->profile_photo_sent_at }}). Klik untuk kirim ulang."
                                                class="rounded bg-cyan-100 px-1.5 py-0.5 text-xs text-cyan-700 hover:bg-cyan-200 cursor-pointer">pic✓⟳</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('adms.users.resend-profile-photo') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="terminal_sn" value="{{ $user->terminal_sn }}">
                                            <input type="hidden" name="pin" value="{{ $user->pin }}">
                                            <button type="submit" title="Foto profil ada di server tapi belum dikonfirmasi di mesin. Klik untuk kirim."
                                                class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-700 hover:bg-amber-200 cursor-pointer">pic?⟳</button>
                                        </form>
                                    @endif
                                @endif

                                @if ($fpCount > 0)
                                    <span title="{{ $fpCount }} sidik jari tersimpan" class="rounded bg-emerald-100 px-1.5 py-0.5 text-xs text-emerald-700">fp✓({{ $fpCount }})</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <form method="POST" action="{{ route('adms.users.sync-user') }}" class="inline">
                                @csrf
                                <input type="hidden" name="terminal_sn" value="{{ $user->terminal_sn }}">
                                <input type="hidden" name="pin" value="{{ $user->pin }}">
                                <button type="submit"
                                    title="Kirim DATA QUERY USERINFO PIN={{ $user->pin }} — tarik data user ini dari mesin"
                                    class="rounded bg-sky-500 px-2 py-1 text-xs font-medium text-white hover:bg-sky-600">⟳ Sync</button>
                            </form>
                            <button
                                onclick="openEditModal(this)"
                                data-sn="{{ $user->terminal_sn }}"
                                data-pin="{{ $user->pin }}"
                                data-name="{{ $user->name }}"
                                data-privilege="{{ $user->privileges }}"
                                data-card="{{ $user->card }}"
                                data-group-id="{{ $user->group_id }}"
                                data-verify="{{ $user->verify }}"
                                class="rounded bg-amber-500 px-2 py-1 text-xs font-medium text-white hover:bg-amber-600">Edit</button>
                            <button
                                onclick="openPhotoModal('{{ $user->terminal_sn }}', '{{ $user->pin }}')"
                                class="ml-1 rounded bg-indigo-600 px-2 py-1 text-xs font-medium text-white hover:bg-indigo-700">Foto</button>
                            <button
                                onclick="openEnrollModal('{{ $user->terminal_sn }}', '{{ $user->pin }}')"
                                class="ml-1 rounded bg-violet-600 px-2 py-1 text-xs font-medium text-white hover:bg-violet-700">Enroll</button>
                            @if ($syncStatus === 'deleted_done' || $syncStatus === 'removed_from_device')
                                <button
                                    onclick="openReactivateModal('{{ $user->terminal_sn }}', '{{ $user->pin }}', @js($user->name), {{ $user->biometric_photo_path ? 'true' : 'false' }}, {{ $user->profile_photo_path ? 'true' : 'false' }})"
                                    class="ml-1 rounded bg-emerald-600 px-2 py-1 text-xs font-medium text-white hover:bg-emerald-700">Reaktivasi</button>
                            @else
                                <button
                                    onclick="openDeleteModal('{{ $user->terminal_sn }}', '{{ $user->pin }}', @js($user->name))"
                                    class="ml-1 rounded bg-rose-600 px-2 py-1 text-xs font-medium text-white hover:bg-rose-700">Hapus</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-6 text-center text-slate-400">Belum ada user tersinkron.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</div>

<div id="modal-enroll-fp" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-violet-700">Enroll Sidik Jari <span id="enroll-fp-pin-label" class="ml-1 font-mono text-sm text-slate-500"></span></h2>
            <button onclick="closeModal('modal-enroll-fp')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <form method="POST" action="{{ route('adms.users.enroll-fingerprint') }}" class="grid gap-3">
            @csrf
            <input type="hidden" id="enroll-fp-sn" name="terminal_sn">
            <input type="hidden" id="enroll-fp-pin" name="pin">
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Pilih Jari</span>
                <select name="fid" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <optgroup label="Tangan Kiri">
                        <option value="0">0 — Kelingking Kiri</option>
                        <option value="1">1 — Jari Manis Kiri</option>
                        <option value="2">2 — Jari Tengah Kiri</option>
                        <option value="3">3 — Telunjuk Kiri</option>
                        <option value="4">4 — Ibu Jari Kiri</option>
                    </optgroup>
                    <optgroup label="Tangan Kanan">
                        <option value="5">5 — Ibu Jari Kanan</option>
                        <option value="6">6 — Telunjuk Kanan</option>
                        <option value="7">7 — Jari Tengah Kanan</option>
                        <option value="8">8 — Jari Manis Kanan</option>
                        <option value="9">9 — Kelingking Kanan</option>
                    </optgroup>
                </select>
            </label>
            <p class="text-xs text-slate-500">Perintah <code class="font-mono">ENROLL FP</code> akan diantrekan. Mesin akan meminta user meletakkan jari saat command diproses.</p>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modal-enroll-fp'); openModal('modal-enroll-face')" class="rounded-lg bg-slate-100 px-4 py-2 text-sm text-violet-700 ring-1 ring-violet-200">Enroll Wajah →</button>
                <button type="button" onclick="closeModal('modal-enroll-fp')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-violet-600 px-4 py-2 text-sm text-white">Antrekan Enroll Jari</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-enroll-face" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-violet-700">Enroll Wajah <span id="enroll-face-pin-label" class="ml-1 font-mono text-sm text-slate-500"></span></h2>
            <button onclick="closeModal('modal-enroll-face')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <form method="POST" action="{{ route('adms.users.enroll-face') }}" class="grid gap-3">
            @csrf
            <input type="hidden" id="enroll-face-sn" name="terminal_sn">
            <input type="hidden" id="enroll-face-pin" name="pin">
            <p class="text-sm text-slate-600">Antrekan perintah enroll wajah ke mesin untuk user ini?</p>
            <p class="text-xs text-slate-500">Perintah <code class="font-mono">ENROLL FACE</code> akan diantrekan. Mesin akan meminta user menatap kamera saat command diproses.</p>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modal-enroll-face'); openModal('modal-enroll-fp')" class="rounded-lg bg-slate-100 px-4 py-2 text-sm text-violet-700 ring-1 ring-violet-200">← Enroll Jari</button>
                <button type="button" onclick="closeModal('modal-enroll-face')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-violet-600 px-4 py-2 text-sm text-white">Antrekan Enroll Wajah</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-pull" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Tarik Data User</h2>
            <button onclick="closeModal('modal-pull')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <form method="POST" action="{{ route('adms.users.pull-users') }}" class="grid gap-3">
            @csrf
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Terminal SN</span>
                <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->sn }}">{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                    @endforeach
                </select>
            </label>
            <p class="text-xs text-slate-500">Perintah <code class="font-mono">DATA QUERY USERINFO</code> akan diantrekan ke mesin.</p>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeModal('modal-pull')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-teal-700 px-4 py-2 text-sm text-white">Antrekan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-photo" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Upload Foto User <span id="photo-pin-label" class="ml-1 font-mono text-sm text-slate-500"></span></h2>
            <button onclick="closeModal('modal-photo')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('adms.users.upload-biometric-photo') }}" enctype="multipart/form-data" class="grid gap-3 rounded-lg border border-indigo-100 p-4">
                @csrf
                <h3 class="text-sm font-semibold text-indigo-700">Foto Template Biometrik</h3>
                <input type="hidden" id="photo-bio-sn" name="terminal_sn">
                <input type="hidden" id="photo-bio-pin" name="pin">
                <label class="text-sm">
                    <span class="mb-1 block text-slate-600">Foto JPG/PNG</span>
                    <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 px-3 py-2" required>
                </label>
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white">Antrekan Foto Biometrik</button>
            </form>
            <form method="POST" action="{{ route('adms.users.upload-profile-photo') }}" enctype="multipart/form-data" class="grid gap-3 rounded-lg border border-cyan-100 p-4">
                @csrf
                <h3 class="text-sm font-semibold text-cyan-700">Foto Profil</h3>
                <input type="hidden" id="photo-prof-sn" name="terminal_sn">
                <input type="hidden" id="photo-prof-pin" name="pin">
                <label class="text-sm">
                    <span class="mb-1 block text-slate-600">Foto JPG/PNG</span>
                    <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 px-3 py-2" required>
                </label>
                <button class="rounded-lg bg-cyan-700 px-4 py-2 text-sm text-white">Antrekan Foto Profil</button>
            </form>
        </div>
        <div class="mt-3 flex justify-end">
            <button type="button" onclick="closeModal('modal-photo')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Tutup</button>
        </div>
    </div>
</div>

<div id="modal-add" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Tambah User</h2>
            <button onclick="closeModal('modal-add')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <form method="POST" action="{{ route('adms.users.store') }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            <label class="text-sm sm:col-span-2">
                <span class="mb-1 block text-slate-600">Terminal SN</span>
                <select name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->sn }}">{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">PIN</span>
                <input name="pin" class="w-full rounded-lg border border-slate-300 px-3 py-2" required>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Nama</span>
                <input name="name" class="w-full rounded-lg border border-slate-300 px-3 py-2" required>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Privilege</span>
                <select name="privilege" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="0">User biasa (0)</option>
                    <option value="14">Superadmin (14)</option>
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Password</span>
                <input name="password" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Card</span>
                <input name="card" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Group</span>
                <input name="group_id" value="1" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Verify</span>
                <input name="verify" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-add')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Antrekan Tambah User</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-edit" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Edit User</h2>
            <button onclick="closeModal('modal-edit')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <form method="POST" action="{{ route('adms.users.update') }}" class="grid gap-3 sm:grid-cols-2">
            @csrf
            @method('PUT')
            <label class="text-sm sm:col-span-2">
                <span class="mb-1 block text-slate-600">Terminal SN</span>
                <select id="edit-sn" name="terminal_sn" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($terminals as $terminal)
                        <option value="{{ $terminal->sn }}">{{ $terminal->sn }} - {{ $terminal->alias }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">PIN <span class="text-slate-400">(tidak dapat diubah)</span></span>
                <input id="edit-pin" name="pin" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-slate-500" readonly>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Nama Baru</span>
                <input id="edit-name" name="name" class="w-full rounded-lg border border-slate-300 px-3 py-2" required>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Privilege</span>
                <select id="edit-privilege" name="privilege" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="0">User biasa (0)</option>
                    <option value="14">Superadmin (14)</option>
                </select>
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Password <span class="text-slate-400">(kosong = tidak diubah)</span></span>
                <input id="edit-password" name="password" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="••••••">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Card</span>
                <input id="edit-card" name="card" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Group</span>
                <input name="group_id" value="1" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">Verify</span>
                <input name="verify" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </label>
            <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-amber-500 px-4 py-2 text-sm text-white">Antrekan Update User</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-reactivate" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-emerald-700">Reaktivasi User</h2>
            <button onclick="closeModal('modal-reactivate')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <p class="mb-3 text-sm text-slate-700">Antrekan reaktivasi <strong id="reactivate-label"></strong> ke mesin?</p>
        <div id="reactivate-info" class="mb-5 rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-600 space-y-1">
            <div>✓ Data user (PIN, nama, privilege, card)</div>
            <div id="reactivate-fp-row">✓ Template sidik jari (dari riwayat sinkronisasi)</div>
            <div id="reactivate-biophoto-row" class="text-slate-400">✗ Foto biometrik — belum tersimpan</div>
            <div id="reactivate-profphoto-row" class="text-slate-400">✗ Foto profil — belum tersimpan</div>
        </div>
        <form method="POST" action="{{ route('adms.users.reactivate') }}">
            @csrf
            <input type="hidden" id="reactivate-sn" name="terminal_sn">
            <input type="hidden" id="reactivate-pin" name="pin">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-reactivate')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm text-white">Ya, Reaktivasi</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-delete" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-rose-700">Hapus User</h2>
            <button onclick="closeModal('modal-delete')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">✕</button>
        </div>
        <p class="mb-5 text-sm text-slate-600">
            Antrekan perintah hapus user <strong id="delete-label"></strong>?<br>
            <span class="text-xs text-slate-400">Perintah akan dikirim ke mesin saat device poll berikutnya.</span>
        </p>
        <form method="POST" action="{{ route('adms.users.delete') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" id="delete-sn" name="terminal_sn">
            <input type="hidden" id="delete-pin" name="pin">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-delete')" class="rounded-lg bg-slate-200 px-4 py-2 text-sm">Batal</button>
                <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm text-white">Ya, Antrekan Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    const el = document.getElementById(id);
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function closeModal(id) {
    const el = document.getElementById(id);
    el.classList.add('hidden');
    el.classList.remove('flex');
}
function openEditModal(btn) {
    document.getElementById('edit-sn').value        = btn.dataset.sn;
    document.getElementById('edit-pin').value       = btn.dataset.pin;
    document.getElementById('edit-name').value      = btn.dataset.name;
    document.getElementById('edit-privilege').value = btn.dataset.privilege;
    document.getElementById('edit-password').value  = '';
    document.getElementById('edit-card').value      = btn.dataset.card;
    var groupInput = document.querySelector('#modal-edit input[name="group_id"]');
    var verifyInput = document.querySelector('#modal-edit input[name="verify"]');
    if (groupInput)  groupInput.value  = btn.dataset.groupId  || '1';
    if (verifyInput) verifyInput.value = btn.dataset.verify   || '0';
    openModal('modal-edit');
}
function openDeleteModal(sn, pin, name) {
    document.getElementById('delete-sn').value  = sn;
    document.getElementById('delete-pin').value = pin;
    document.getElementById('delete-label').textContent = name + ' (PIN: ' + pin + ')';
    openModal('modal-delete');
}
function openReactivateModal(sn, pin, name, hasBiophoto, hasProfphoto) {
    document.getElementById('reactivate-sn').value  = sn;
    document.getElementById('reactivate-pin').value = pin;
    document.getElementById('reactivate-label').textContent = name + ' (PIN: ' + pin + ')';
    var bioRow  = document.getElementById('reactivate-biophoto-row');
    var profRow = document.getElementById('reactivate-profphoto-row');
    if (hasBiophoto) {
        bioRow.textContent  = '✓ Foto biometrik — tersimpan, akan di-re-push';
        bioRow.className    = 'text-emerald-700';
    } else {
        bioRow.textContent  = '✗ Foto biometrik — belum tersimpan';
        bioRow.className    = 'text-slate-400';
    }
    if (hasProfphoto) {
        profRow.textContent = '✓ Foto profil — tersimpan, akan di-re-push';
        profRow.className   = 'text-emerald-700';
    } else {
        profRow.textContent = '✗ Foto profil — belum tersimpan';
        profRow.className   = 'text-slate-400';
    }
    openModal('modal-reactivate');
}
function openPhotoModal(sn, pin) {
    document.getElementById('photo-bio-sn').value  = sn;
    document.getElementById('photo-bio-pin').value = pin;
    document.getElementById('photo-prof-sn').value = sn;
    document.getElementById('photo-prof-pin').value = pin;
    document.getElementById('photo-pin-label').textContent = 'PIN: ' + pin;
    openModal('modal-photo');
}
function openEnrollModal(sn, pin) {
    document.getElementById('enroll-fp-sn').value   = sn;
    document.getElementById('enroll-fp-pin').value  = pin;
    document.getElementById('enroll-fp-pin-label').textContent = 'PIN: ' + pin;
    document.getElementById('enroll-face-sn').value  = sn;
    document.getElementById('enroll-face-pin').value = pin;
    document.getElementById('enroll-face-pin-label').textContent = 'PIN: ' + pin;
    openModal('modal-enroll-fp');
}
['modal-add', 'modal-edit', 'modal-delete', 'modal-pull', 'modal-photo', 'modal-reactivate', 'modal-enroll-fp', 'modal-enroll-face'].forEach(function (id) {
    document.getElementById(id).addEventListener('click', function (e) {
        if (e.target === this) closeModal(id);
    });
});
</script>
</body>
</html>
