{{-- Tata letak layar masuk (Figma D12/D13): panel biru dengan foto di kiri, formulir di kanan. --}}
<div class="grid min-h-dvh lg:grid-cols-[640px_1fr] lg:gap-0 lg:p-6">
    <aside class="relative hidden flex-col justify-between overflow-hidden rounded-card bg-gradient-to-t from-blue-deep via-[#0a8ccc] to-blue p-16 text-white lg:flex">
        <a href="{{ route('home') }}" class="enter w-fit" aria-label="by.vote, ke beranda">
            <img src="{{ asset('img/byvote-logo-mono-white.svg') }}" alt="by.vote" width="190" height="96" class="h-24 w-auto">
        </a>
        <div>
            <div class="flex items-end gap-3">
                @foreach ([['p02', 'h-[190px] w-[150px]', '-3deg'], ['p07', 'h-[240px] w-[150px]', '0deg'], ['p06', 'h-[200px] w-[150px]', '3deg']] as $i => [$photo, $size, $rot])
                    <img src="{{ asset("img/people/$photo.webp") }}" alt="" width="306" height="450"
                         class="enter-pop {{ $size }} rounded-card object-cover shadow-[0_20px_40px_-20px_rgb(10_17_40/0.6)]" style="--i:{{ $i }};--r:{{ $rot }}">
                @endforeach
            </div>
            <h2 class="enter mt-12 text-[3.25rem] leading-[1.1] font-medium tracking-[-0.02em]" style="--i:3">Satu nomor, <em>banyak</em> dukungan</h2>
            <p class="enter mt-5 max-w-md text-lg leading-relaxed text-white" style="--i:4">Masuk dengan nomor by.U untuk mengumpulkan suara dari setiap pembelian dan mendukung jagoanmu.</p>
        </div>
    </aside>

    <div class="flex flex-col px-4 py-6 sm:px-6 lg:justify-center lg:px-16">
        <a href="{{ route('home') }}" class="mb-10 w-fit lg:hidden" aria-label="by.vote, ke beranda">
            <img src="{{ asset('img/byvote-logo-on-light.svg') }}" alt="by.vote" width="88" height="44" class="h-11 w-auto">
        </a>
        <div class="enter mx-auto w-full max-w-[420px]" style="--i:1">
            {{ $slot }}
        </div>
    </div>
</div>
