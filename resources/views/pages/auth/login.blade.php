<x-layouts.app title="Masuk">
    <section class="container-page grid max-w-5xl items-center gap-10 pt-12 lg:grid-cols-2">
        <div class="hidden lg:block">
            <div class="relative overflow-hidden rounded-card bg-gradient-to-br from-blue-deep to-blue p-10 text-white">
                <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" class="ml-auto w-48">
                <h2 class="mt-4 text-3xl font-semibold tracking-tight">Satu nomor by.U, satu <em>suara</em> yang berarti</h2>
                <p class="mt-3 text-white">Nomor baru langsung dapat 2 suara sambutan.</p>
            </div>
        </div>
        <div class="card p-6 sm:p-8">
            <h1 class="text-3xl font-semibold tracking-tight">Masuk atau daftar</h1>
            <p class="mt-2 text-ink-2">Pakai nomor by.U kamu. Kami kirim kode OTP untuk verifikasi.</p>
            <form method="POST" action="{{ route('login.send') }}" class="mt-6" novalidate>
                @csrf
                <label for="msisdn" class="label">Nomor by.U</label>
                <input id="msisdn" name="msisdn" type="tel" inputmode="tel" autocomplete="tel" placeholder="0851 2345 6789"
                       value="{{ old('msisdn') }}" class="input" required aria-describedby="msisdn-help @error('msisdn') msisdn-error @enderror" @error('msisdn') aria-invalid="true" @enderror>
                @error('msisdn')<p id="msisdn-error" class="field-error">{{ $message }}</p>@enderror
                <p id="msisdn-help" class="mt-2 text-xs text-ink-3">Nomor tidak pernah ditampilkan publik.</p>
                <button class="btn btn-primary btn-lg mt-6 w-full">Kirim kode OTP</button>
            </form>
            <div class="mt-6 rounded-card bg-cloud p-4 text-sm">
                <p class="font-semibold">Akun demo</p>
                <p class="mt-1 text-ink-2">Pengguna <span class="font-mono">0812 3456 0001</span> · Panitia <span class="font-mono">0811 0000 0002</span> · Admin <span class="font-mono">0811 0000 0001</span>. Kode OTP tampil di layar berikutnya.</p>
            </div>
        </div>
    </section>
</x-layouts.app>
