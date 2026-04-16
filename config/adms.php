<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Persetujuan Device
    |--------------------------------------------------------------------------
    | Jika diaktifkan, hanya device dengan is_approved = true di iclock_terminal
    | yang boleh mengirim data. Device baru otomatis terdaftar namun diblokir
    | sampai administrator menyetujuinya. Endpoint GET (init/heartbeat) tetap
    | diizinkan agar device tidak masuk ke kondisi error.
    */
    'require_approval' => (bool) env('ADMS_REQUIRE_APPROVAL', false),

    /*
    |--------------------------------------------------------------------------
    | Validasi CommKey (Opsional)
    |--------------------------------------------------------------------------
    | Jika diaktifkan, setiap request harus menyertakan CommKey yang cocok
    | dengan ADMS_COMMKEY. Beberapa firmware mengirim nama parameter berbeda,
    | sehingga nama fallback diizinkan.
    */
    'require_commkey' => (bool) env('ADMS_REQUIRE_COMMKEY', false),
    'commkey' => env('ADMS_COMMKEY', ''),
    'commkey_params' => env('ADMS_COMMKEY_PARAMS', 'CommKey,commkey,COMKey,key,Key'),

    /*
    |--------------------------------------------------------------------------
    | Daftar Putih IP
    |--------------------------------------------------------------------------
    | Daftar IP address atau CIDR (dipisah koma) yang diizinkan mengirim
    | request ADMS. Kosongkan untuk mengizinkan semua IP.
    | Contoh: "192.168.1.0/24,10.0.0.5"
    */
    'allowed_ips' => env('ADMS_ALLOWED_IPS', ''),

    /*
    |--------------------------------------------------------------------------
    | Rate Limit (request per menit per SN device)
    |--------------------------------------------------------------------------
    | Device ZKTeco biasanya polling setiap 30 detik (± 2 req/menit). Nilai
    | default memberi ruang burst untuk sinkronisasi awal.
    | Set ke 0 untuk menonaktifkan rate limiting.
    */
    'rate_limit' => (int) env('ADMS_RATE_LIMIT', 120),
];
