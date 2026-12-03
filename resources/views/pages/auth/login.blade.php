<x-layouts.app title="Masuk" :bare="true" body-class="bg-white">
    <x-auth-shell>
        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ink-2 hover:text-navy"><x-icon name="arrow-left" size="16" />Kembali ke beranda</a>
        <h1 class="mt-3 text-[2.5rem] leading-[1.1] font-semibold tracking-[-0.02em]">Masuk pakai <em>nomor HP</em></h1>
        <p class="mt-3 text-ink-2">Tanpa kata sandi. Cukup kode OTP lewat SMS.</p>

        <form method="POST" action="{{ route('login.send') }}" class="mt-7" novalidate>
            @csrf
            <label for="msisdn" class="label">Nomor HP</label>
            <div @class(['flex min-h-[52px] items-center rounded-control border bg-white focus-within:border-blue focus-within:ring-3 focus-within:ring-blue/20', 'border-danger' => $errors->has('msisdn'), 'border-line' => ! $errors->has('msisdn')])>
                <span class="flex items-center gap-1.5 border-r border-line px-3.5 text-sm font-semibold"><span aria-hidden="true">🇮🇩</span>+62</span>
                <input id="msisdn" name="msisdn" type="tel" inputmode="numeric" maxlength="13" pattern="8[0-9]{8,11}" title="Mulai dari angka 8, contoh 812 3456 7890" data-msisdn autocomplete="tel-national" placeholder="812 3456 7890"
                       value="{{ old('msisdn') }}" class="min-w-0 flex-1 bg-transparent px-3.5 text-base outline-none" required
                       aria-describedby="msisdn-help @error('msisdn') msisdn-error @enderror" @error('msisdn') aria-invalid="true" @enderror>
            </div>
            @error('msisdn')<p id="msisdn-error" class="field-error">{{ $message }}</p>@enderror
            <p id="msisdn-help" class="mt-2 text-xs text-ink-3">Mulai dari angka 8. Nomor tidak pernah tampil publik.</p>
            <button class="btn btn-dark btn-lg mt-6 w-full">Kirim kode OTP <x-icon name="arrow-up-right" size="18" /></button>
        </form>

        <div class="my-6 flex items-center gap-3 text-xs text-ink-3"><span class="h-px flex-1 bg-line"></span>belum punya nomor?<span class="h-px flex-1 bg-line"></span></div>
        <a href="{{ route('shop', ['tab' => 'kartu']) }}" class="btn btn-outline btn-lg w-full">Beli kartu perdana, dapat 2 suara</a>

        <details class="mt-6 rounded-control bg-cloud px-3.5 py-2.5 text-xs text-ink-2">
            <summary class="cursor-pointer font-semibold text-navy">Akun demo</summary>
            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 tabular-nums">
                <dt>Pelanggan</dt><dd class="font-semibold">812 3456 0001</dd>
                <dt>Panitia</dt><dd class="font-semibold">811 0000 0002</dd>
                <dt>Admin</dt><dd class="font-semibold">811 0000 0001</dd>
            </dl>
        </details>
        <p class="mt-6 text-xs leading-relaxed text-ink-3">Dengan masuk, kamu setuju dengan <a href="{{ route('help') }}#syarat" class="underline">Syarat &amp; Ketentuan</a> dan <a href="{{ route('help') }}#privasi" class="underline">Kebijakan Privasi</a> by.vote.</p>
    </x-auth-shell>
</x-layouts.app>
