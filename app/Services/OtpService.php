<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

/**
 * OTP simulasi. Di produksi kode dikirim lewat SMS gateway Telkomsel;
 * di prototipe kode ditampilkan di layar agar alur bisa dicoba.
 */
class OtpService
{
    public const TTL_MINUTES = 5;

    public function issue(string $msisdn): string
    {
        $code = (string) random_int(100000, 999999);

        OtpCode::where('msisdn', $msisdn)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        OtpCode::create([
            'msisdn' => $msisdn,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        return $code;
    }

    /** @return bool true jika kode cocok dan masih berlaku */
    public function verify(string $msisdn, string $code): bool
    {
        $otp = OtpCode::where('msisdn', $msisdn)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || $otp->attempts >= OtpCode::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->forceFill(['consumed_at' => now()])->save();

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
