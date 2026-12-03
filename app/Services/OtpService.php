<?php

namespace App\Services;


/**
 * OTP simulasi. Di produksi kode dikirim lewat SMS gateway Telkomsel;
 * di prototipe kode ditampilkan di layar agar alur bisa dicoba.
 */
class OtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    /**
     * Kode disimpan (dalam bentuk hash) di sesi terenkripsi, bukan di database,
     * supaya kirim ulang dan verifikasi tetap cocok walau dilayani server yang berbeda.
     */
    public function issue(string $msisdn): string
    {
        $code = (string) random_int(100000, 999999);

        session()->put('otp', [
            'msisdn' => $msisdn,
            'hash' => hash_hmac('sha256', $msisdn.'|'.$code, (string) config('app.key')),
            'exp' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
            'tries' => 0,
        ]);

        return $code;
    }

    /** @return bool true jika kode cocok dan masih berlaku */
    public function verify(string $msisdn, string $code): bool
    {
        $otp = session('otp');

        if (! is_array($otp) || $otp['msisdn'] !== $msisdn || $otp['exp'] < now()->getTimestamp() || $otp['tries'] >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! hash_equals($otp['hash'], hash_hmac('sha256', $msisdn.'|'.$code, (string) config('app.key')))) {
            session()->put('otp.tries', $otp['tries'] + 1);

            return false;
        }

        session()->forget('otp');

        return true;
    }

    /** Normalisasi ke 62xxxxxxxxxx; null jika bukan nomor seluler Indonesia yang valid. */
    public static function normalize(string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', $input);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^628\d{8,11}$/', $digits) ? $digits : null;
    }
}
