<?php

namespace App\Services;

use App\Models\OtpCode;


/**
 * OTP simulasi. Di produksi kode dikirim lewat SMS gateway Telkomsel;
 * di prototipe kode ditampilkan di layar agar alur bisa dicoba.
 */
class OtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    /**
     * Kode disimpan dalam bentuk hash di tabel otp_codes (API tanpa sesi),
     * jadi kirim ulang dan verifikasi tetap cocok walau dilayani server yang berbeda.
     */
    public function issue(string $msisdn): string
    {
        $code = (string) random_int(100000, 999999);

        OtpCode::where('msisdn', $msisdn)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        OtpCode::create([
            'msisdn' => $msisdn,
            'code_hash' => $this->hash($msisdn, $code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        return $code;
    }

    /** @return bool true jika kode cocok dan masih berlaku */
    public function verify(string $msisdn, string $code): bool
    {
        $otp = OtpCode::where('msisdn', $msisdn)->whereNull('consumed_at')->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! hash_equals($otp->code_hash, $this->hash($msisdn, $code))) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['consumed_at' => now()]);

        return true;
    }

    private function hash(string $msisdn, string $code): string
    {
        return hash_hmac('sha256', $msisdn.'|'.$code, (string) config('app.key'));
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
