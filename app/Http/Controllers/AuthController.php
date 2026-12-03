<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        // Kembali ke halaman asal setelah login. Hanya path internal (cegah open redirect).
        $to = (string) $request->query('ke', '');
        if (preg_match('#^/(?![/\\\\])[^\s]*$#', $to)) {
            $request->session()->put('url.intended', url($to));
        }

        return view('pages.auth.login');
    }

    public function sendOtp(Request $request, OtpService $otp)
    {
        $request->validate(['msisdn' => ['required', 'string', 'max:20']], [
            'msisdn.required' => 'Masukkan nomor HP kamu.',
        ]);

        $msisdn = OtpService::normalize($request->input('msisdn'));
        if (! $msisdn) {
            return back()->withInput()->withErrors(['msisdn' => 'Format nomor belum benar. Mulai dari 8, contoh 812 3456 7890.']);
        }

        $code = $otp->issue($msisdn);
        $request->session()->put('otp_msisdn', $msisdn);

        // Prototipe: tidak ada SMS gateway, jadi kode ditampilkan sekali di layar verifikasi.
        if (config('byvote.show_demo_otp')) {
            $request->session()->flash('demo_otp', $code);
        }

        return redirect()->route('login.verify');
    }

    public function showVerify(Request $request)
    {
        $msisdn = $request->session()->get('otp_msisdn');
        if (! $msisdn) {
            return redirect()->route('login');
        }

        $local = substr($msisdn, 2);

        return view('pages.auth.verify', [
            'masked' => '+62 '.substr($local, 0, 3).' •••• '.substr($local, -4),
        ]);
    }

    public function verify(Request $request, OtpService $otp, OrderService $orders)
    {
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Masukkan 6 digit kode OTP.',
            'code.digits' => 'Kode OTP terdiri dari 6 angka.',
        ]);

        $msisdn = $request->session()->get('otp_msisdn');
        if (! $msisdn) {
            return redirect()->route('login');
        }

        if (! $otp->verify($msisdn, $request->input('code'))) {
            AuditLog::record('auth.otp_failed', ['msisdn_tail' => substr($msisdn, -4)], null);

            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa. Coba lagi atau kirim ulang kode.']);
        }

        $user = User::where('msisdn', $msisdn)->first();
        $isNew = false;
        if (! $user) {
            $user = User::create(['msisdn' => $msisdn, 'name' => 'Pendukung '.substr($msisdn, -4)]);
            $isNew = true;
        }

        if ($user->is_blocked) {
            return back()->withErrors(['code' => 'Akun ini sedang dibekukan. Hubungi tim bantuan.']);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->forget('otp_msisdn');

        AuditLog::record('auth.login', ['new' => $isNew], $user->id);

        if ($isNew && $orders->grantWelcomeBonus($user)) {
            $request->session()->flash('toast', 'Selamat datang! 2 suara sambutan sudah masuk ke Dompet Suara.');
        }

        if ($user->isStaff()) {
            $request->session()->forget('url.intended');

            return redirect($user->homeRoute());
        }

        return redirect()->intended(route('wallet'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
