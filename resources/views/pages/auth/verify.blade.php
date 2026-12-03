<x-layouts.app title="Verifikasi OTP" :bare="true" body-class="bg-white">
    <x-auth-shell>
        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ink-2 hover:text-navy"><x-icon name="arrow-left" size="16" />Ganti nomor</a>
        <h1 class="mt-3 text-[2.5rem] leading-[1.1] font-semibold tracking-[-0.02em]">Masukkan <em>kode OTP</em></h1>
        <p class="mt-3 text-ink-2">Kode 6 digit dikirim ke {{ $masked }}. Berlaku 5 menit.</p>

        @if (session('demo_otp'))
            <div class="mt-5 rounded-card border border-yellow bg-yellow-50 p-4 text-sm" role="note">
                <p class="font-semibold">Mode prototipe</p>
                <p class="mt-1">Belum ada SMS gateway, jadi kode ditampilkan di sini: <strong class="text-lg tracking-widest tabular-nums">{{ session('demo_otp') }}</strong></p>
            </div>
        @endif

        <form method="POST" action="{{ route('login.verify.submit') }}" class="mt-6">
            @csrf
            <label for="code" class="label">Kode OTP</label>
            <div class="relative w-fit" data-otp-boxes>
                <div class="flex gap-2.5" aria-hidden="true">
                    @for ($i = 0; $i < 6; $i++)
                        <span class="grid size-12 place-items-center rounded-control border border-line bg-white text-xl font-semibold tabular-nums transition-colors duration-150 sm:size-[52px]" data-otp-box></span>
                    @endfor
                </div>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}"
                       class="absolute inset-0 size-full cursor-text bg-transparent text-transparent caret-transparent opacity-0 outline-none" required autofocus data-otp
                       @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
            </div>
            @error('code')<p id="code-error" class="field-error">{{ $message }}</p>@enderror
            <button class="btn btn-dark btn-lg mt-6 w-full">Verifikasi &amp; masuk <x-icon name="arrow-up-right" size="18" /></button>
        </form>
        <form method="POST" action="{{ route('login.send') }}" class="mt-2">
            @csrf
            <input type="hidden" name="msisdn" value="0{{ substr(session('otp_msisdn'), 2) }}">
            <button class="btn btn-ghost w-full" data-resend="45">Kirim ulang kode</button>
        </form>
        <p class="mt-4 flex items-center gap-3 rounded-card bg-yellow-50 px-4 py-3 text-sm"><x-icon name="gift" size="18" />Akun baru dapat 2 suara sambutan setelah verifikasi.</p>
    </x-auth-shell>
</x-layouts.app>
