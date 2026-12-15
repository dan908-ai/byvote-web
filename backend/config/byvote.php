<?php

return [
    // Tampilkan kode OTP di layar (mode prototipe tanpa SMS gateway).
    'show_demo_otp' => (bool) env('BYVOTE_SHOW_DEMO_OTP', true),

    // Alamat frontend (dipakai di halaman info API).
    'frontend_url' => explode(',', (string) env('FRONTEND_URL', 'http://localhost:5173'))[0],

    // Ganti nilai ini (mis. tanggal hari ini) lalu redeploy untuk mengisi ulang data demo di Postgres.
    'reseed_key' => env('BYVOTE_RESEED_KEY', 'awal'),
];
