<?php

return [
    // Tampilkan kode OTP di layar (mode prototipe tanpa SMS gateway).
    'show_demo_otp' => (bool) env('BYVOTE_SHOW_DEMO_OTP', true),
];
