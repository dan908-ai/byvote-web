<x-layouts.app title="Verifikasi OTP">
    <section class="container-page max-w-md pt-12">
        <div class="card p-6 sm:p-8">
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-ink-2 hover:text-navy"><x-icon name="arrow-left" size="16" />Ganti nomor</a>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">Masukkan kode OTP</h1>
            <p class="mt-2 text-ink-2">Kode 6 digit dikirim ke {{ $masked }}. Berlaku 5 menit.</p>

            @if (session('demo_otp'))
                <div class="mt-5 rounded-card border border-yellow bg-yellow-50 p-4 text-sm" role="note">
                    <p class="font-semibold">Mode prototipe</p>
                    <p class="mt-1">Belum ada SMS gateway, jadi kode ditampilkan di sini: <strong class="font-mono text-lg tracking-widest">{{ session('demo_otp') }}</strong></p>
                </div>
            @endif

            <form method="POST" action="{{ route('login.verify.submit') }}" class="mt-6">
                @csrf
                <label for="code" class="label">Kode OTP</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}"
                       class="input text-center font-mono text-2xl tracking-[0.5em]" required autofocus data-otp @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')<p id="code-error" class="field-error">{{ $message }}</p>@enderror
                <button class="btn btn-primary btn-lg mt-6 w-full">Verifikasi & masuk</button>
            </form>
            <form method="POST" action="{{ route('login.send') }}" class="mt-3">
                @csrf
                <input type="hidden" name="msisdn" value="0{{ substr(session('otp_msisdn'), 2) }}">
                <button class="btn btn-ghost w-full">Kirim ulang kode</button>
            </form>
        </div>
    </section>
</x-layouts.app>
