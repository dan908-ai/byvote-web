<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OtpService;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Masuk tanpa kata sandi: nomor HP + OTP, lalu API mengembalikan token Bearer (Sanctum). */
class AuthController extends Controller
{
    public function sendOtp(Request $request, OtpService $otp)
    {
        $request->validate(['msisdn' => ['required', 'string', 'max:20']], [
            'msisdn.required' => 'Masukkan nomor HP kamu.',
        ]);

        $msisdn = OtpService::normalize($request->input('msisdn'));
        if (! $msisdn) {
            throw ValidationException::withMessages(['msisdn' => 'Format nomor belum benar. Mulai dari 8, contoh 812 3456 7890.']);
        }

        $code = $otp->issue($msisdn);
        $local = substr($msisdn, 2);

        return response()->json([
            'msisdn' => $msisdn,
            'masked' => '+62 '.substr($local, 0, 3).' •••• '.substr($local, -4),
            'ttl_minutes' => OtpService::TTL_MINUTES,
            // Prototipe: belum ada SMS gateway, jadi kode dikirim ke layar verifikasi.
            'demo_otp' => config('byvote.show_demo_otp') ? $code : null,
        ]);
    }

    public function verify(Request $request, OtpService $otp, OrderService $orders)
    {
        $request->validate([
            'msisdn' => ['required', 'string', 'max:20'],
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan 6 digit kode OTP.',
            'code.digits' => 'Kode OTP terdiri dari 6 angka.',
        ]);

        $msisdn = OtpService::normalize($request->input('msisdn'));
        if (! $msisdn || ! $otp->verify($msisdn, $request->input('code'))) {
            AuditLog::record('auth.otp_failed', ['msisdn_tail' => substr((string) $msisdn, -4)], null);
            throw ValidationException::withMessages(['code' => 'Kode salah atau sudah kedaluwarsa. Coba lagi atau kirim ulang kode.']);
        }

        $user = User::where('msisdn', $msisdn)->first();
        $isNew = false;
        if (! $user) {
            $user = User::create(['msisdn' => $msisdn, 'name' => 'Pendukung '.substr($msisdn, -4)]);
            $isNew = true;
        }

        if ($user->is_blocked) {
            throw ValidationException::withMessages(['code' => 'Akun ini sedang dibekukan. Hubungi tim bantuan.']);
        }

        AuditLog::record('auth.login', ['new' => $isNew], $user->id);
        $bonus = $isNew && $orders->grantWelcomeBonus($user);

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user' => Present::me($user),
            'toast' => $bonus ? 'Selamat datang! 2 suara sambutan sudah masuk ke Dompet Suara.' : null,
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => Present::me($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }
}
