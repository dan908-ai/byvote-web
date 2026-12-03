<x-layouts.app title="Masuk" :bare="true" body-class="bg-white">
    <x-auth-shell>
        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ink-2 hover:text-navy"><x-icon name="arrow-left" size="16" />Kembali ke beranda</a>
        <h1 class="mt-3 text-[2.5rem] leading-[1.1] font-semibold tracking-[-0.02em]">Masuk pakai <em>nomor by.U</em></h1>
        <p class="mt-3 text-ink-2">Kami kirim kode OTP lewat SMS. Satu nomor by.U untuk satu akun.</p>

        <form method="POST" action="{{ route('login.send') }}" class="mt-7" novalidate>
            @csrf
            <label for="msisdn" class="label">Nomor by.U</label>
            <div @class(['flex min-h-[52px] items-center rounded-control border bg-white focus-within:border-blue focus-within:ring-3 focus-within:ring-blue/20', 'border-danger' => $errors->has('msisdn'), 'border-line' => ! $errors->has('msisdn')])>
                <span class="flex items-center gap-1.5 border-r border-line px-3.5 text-sm font-semibold"><span aria-hidden="true">🇮🇩</span>+62</span>
                <input id="msisdn" name="msisdn" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="812 3456 7890"
                       value="{{ old('msisdn') }}" class="min-w-0 flex-1 bg-transparent px-3.5 text-base outline-none" required
                       aria-describedby="msisdn-help @error('msisdn') msisdn-error @enderror" @error('msisdn') aria-invalid="true" @enderror>
            </div>
            @error('msisdn')<p id="msisdn-error" class="field-error">{{ $message }}</p>@enderror
            <p id="msisdn-help" class="mt-2 text-xs text-ink-3">Kami kirim kode OTP ke nomor ini. Nomor tidak pernah tampil publik.</p>
            <button class="btn btn-dark btn-lg mt-6 w-full">Kirim kode OTP <x-icon name="arrow-up-right" size="18" /></button>
        </form>

        <div class="my-6 flex items-center gap-3 text-xs text-ink-3"><span class="h-px flex-1 bg-line"></span>belum punya nomor by.U?<span class="h-px flex-1 bg-line"></span></div>
        <a href="{{ route('shop', ['tab' => 'kartu']) }}" class="btn btn-outline btn-lg w-full">Beli kartu perdana · +2 suara</a>

        <div class="mt-6 rounded-card bg-cloud p-4 text-sm">
            <p class="font-semibold">Akun demo</p>
            <p class="mt-1 text-ink-2">Pengguna <span class="font-semibold tabular-nums">0812 3456 0001</span> · Panitia <span class="font-semibold tabular-nums">0811 0000 0002</span> · Admin <span class="font-semibold tabular-nums">0811 0000 0001</span>. Kode OTP tampil di layar berikutnya.</p>
        </div>
        <p class="mt-6 text-xs leading-relaxed text-ink-3">Dengan masuk, kamu setuju dengan <a href="{{ route('help') }}#syarat" class="underline">Syarat &amp; Ketentuan</a> dan <a href="{{ route('help') }}#privasi" class="underline">Kebijakan Privasi</a> by.vote.</p>
    </x-auth-shell>
</x-layouts.app>
