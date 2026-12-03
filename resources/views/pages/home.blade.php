<x-layouts.app :overlay-nav="true" body-class="bg-white">
    <x-slot:preload>
        <link rel="preload" as="image" href="{{ asset('img/illus/sky.webp') }}" media="(min-width: 768px)">
        <link rel="preload" as="image" href="{{ asset('img/illus/sky-sm.webp') }}" media="(max-width: 767px)">
    </x-slot:preload>

    {{-- HERO --}}
    <section class="relative overflow-hidden bg-[#2fb5ec] pt-32 sm:pt-40">
        <picture>
            <source media="(max-width: 767px)" srcset="{{ asset('img/illus/sky-sm.webp') }}">
            <img src="{{ asset('img/illus/sky.webp') }}" alt="" width="1440" height="900" fetchpriority="high"
                 class="absolute inset-0 size-full object-cover object-top">
        </picture>
        <div class="absolute inset-x-0 top-0 h-[720px] bg-gradient-to-b from-[#0478b8]/70 via-[#0a8fd0]/45 to-transparent" aria-hidden="true"></div>
        <div class="container-page relative text-center text-white">
            <p class="inline-flex items-center gap-2 rounded-control bg-white px-3 py-1.5 text-xs font-semibold text-navy shadow-sm">
                <span class="grid size-5 place-items-center rounded-[4px] bg-yellow"><x-icon name="sparkle" size="12" /></span>
                Konsep Inlife × by.U · Musim Vote 2026
            </p>
            <h1 class="h-display mx-auto mt-6 max-w-[820px] [text-shadow:0_2px_24px_rgb(0_80_140/0.25)]">
                Beli by.U, Dapat <em>Suara</em>, Dukung <em>Jagoanmu</em>
            </h1>
            <p class="mx-auto mt-5 max-w-[620px] text-base leading-relaxed text-white sm:text-lg">
                Setiap kartu perdana, paket, atau ballot by.U memberi minimal 2 suara. Pakai untuk tim, duta, atau kandidat favoritmu, lalu lihat hasilnya naik secara live.
            </p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('events.index', ['status' => 'buka']) }}" class="btn btn-primary btn-lg">Mulai Vote <x-icon name="arrow-up-right" size="18" /></a>
                <a href="{{ route('shop') }}" class="btn btn-lg border border-white bg-white text-navy hover:bg-cloud">Dapatkan Suara <x-icon name="arrow-up-right" size="18" /></a>
            </div>
        </div>

        {{-- Mockup --}}
        <div class="container-page relative mt-14 flex items-end justify-center gap-6 lg:gap-7">
            <div class="mb-28 hidden w-[280px] text-left lg:block">
                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold">{{ $leaders->first()?->category?->name ?? 'Klasemen' }}</p>
                        <span class="badge badge-live badge-dot">LIVE</span>
                    </div>
                    @php $max = max(1, $leaders->max('votes_count')); @endphp
                    <ul class="mt-3 space-y-3">
                        @foreach ($leaders as $i => $c)
                            <li class="flex items-center gap-3">
                                <span class="grid size-8 place-items-center rounded-control {{ $i === 0 ? 'bg-yellow-50 text-[#8a6d00]' : 'bg-blue-50 text-blue-deep' }}"><x-icon :name="$i === 0 ? 'trophy' : 'flame'" size="15" /></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex justify-between text-[13px]"><span class="truncate font-medium">{{ $c->name }}</span><span class="tabular-nums text-ink-3">{{ angka($c->votes_count) }}</span></div>
                                    <div class="progress mt-1"><span style="width: {{ round($c->votes_count / $max * 100) }}%" @class(['!bg-yellow' => $i === 0])></span></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="w-[300px] rounded-t-[28px] border-[10px] border-b-0 border-navy bg-white p-4 pb-6 text-left shadow-2xl sm:w-[320px]">
                <div class="flex items-center gap-3">
                    <x-avatar src="{{ asset('img/people/thumb/p08.webp') }}" name="Raka" :size="40" />
                    <div><p class="text-sm font-semibold">Hai, Raka</p><p class="text-xs text-ink-3">Siap dukung jagoanmu?</p></div>
                </div>
                <div class="relative mt-4 overflow-hidden rounded-card bg-gradient-to-br from-blue to-blue-deep p-4 text-white">
                    <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" class="absolute -right-3 -bottom-4 w-28">
                    <p class="text-xs font-medium text-white/85">Dompet Suara</p>
                    <p class="mt-1 text-4xl font-bold">24 <span class="text-sm font-medium">suara</span></p>
                    <div class="mt-3 flex gap-2"><span class="rounded-control bg-yellow px-3 py-1.5 text-xs font-semibold text-navy">Pakai</span><span class="rounded-control bg-white/20 px-3 py-1.5 text-xs font-semibold">+ Tambah</span></div>
                </div>
                <p class="mt-4 text-sm font-semibold">Klasemen live</p>
                <ul class="mt-2 space-y-2">
                    @foreach ($leaders as $i => $c)
                        <li class="flex items-center gap-3 rounded-control bg-cloud px-3 py-2 text-[13px]">
                            <span class="w-3 font-semibold text-ink-3">{{ $i + 1 }}</span>
                            <span class="size-8 overflow-hidden rounded-control"><x-candidate-photo :candidate="$c" :thumb="true" class="text-[10px]" /></span>
                            <span class="flex-1 truncate font-medium">{{ $c->name }}</span>
                            <span class="tabular-nums">{{ angka($c->votes_count) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="mb-40 hidden w-[280px] text-left lg:block">
                <div class="card p-4">
                    <div class="flex items-center justify-between"><p class="text-sm font-semibold">Vote masuk</p><a href="{{ $spotlight ? route('events.show', $spotlight) : route('events.index') }}" class="text-xs font-semibold text-blue-deep">Lihat semua</a></div>
                    <ul class="mt-3 space-y-3">
                        @foreach ($feed as $v)
                            <li class="flex items-center gap-3">
                                <x-avatar :user="$v->is_anonymous ? null : $v->user" :name="$v->supporterName()" :size="32" />
                                <div class="min-w-0 flex-1 text-[13px]"><p class="truncate font-medium">{{ $v->supporterName() }}</p><p class="truncate text-ink-3">untuk {{ $v->candidate->name }}</p></div>
                                <span class="vote-chip">+{{ $v->amount }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- TENTANG + BENTO --}}
    <section class="container-page py-20 sm:py-28">
        <div class="flex items-start justify-between gap-6">
            <p class="eyebrow">Tentang by.vote</p>
            <p class="hidden max-w-[240px] text-right text-xs leading-relaxed text-ink-3 sm:block">Menghubungkan pelanggan by.U dengan ajang favorit di seluruh Indonesia</p>
        </div>
        <p class="mt-8 max-w-[1100px] text-2xl leading-snug font-semibold tracking-[-0.02em] sm:text-[2.5rem] sm:leading-[1.2]">
            by.vote mengubah setiap pembelian kartu perdana dan paket by.U menjadi hak suara untuk ajang favoritmu.
            <span class="text-ink-3">Dari pemilihan duta kampus sampai tim paskibra sekolah, semua dukungan tercatat transparan dan bisa kamu pantau langsung.</span>
        </p>

        <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-[1fr_1.05fr_0.95fr]">
            <div class="relative min-h-[340px] overflow-hidden rounded-card bg-blue">
                <img src="{{ asset('img/people/p01.webp') }}" alt="Pendukung tersenyum" width="306" height="450" loading="lazy" class="absolute inset-0 size-full object-cover">
                <div class="absolute inset-x-4 bottom-4 rounded-card bg-white p-4">
                    <p class="text-3xl font-bold">{{ $stats['events'] }} event</p>
                    <p class="mt-1 text-sm text-ink-2">sedang membuka voting sekarang. Pilih arena dan mulai dukung.</p>
                </div>
            </div>
            <div class="flex min-h-[340px] flex-col justify-between rounded-card bg-cloud p-6">
                <div>
                    <p class="text-sm text-ink-2">Pendukung aktif</p>
                    <p class="mt-1 text-5xl font-bold tracking-tight tabular-nums">{{ angka($stats['supporters']) }}</p>
                </div>
                <div>
                    <div class="flex -space-x-2">
                        @foreach (['p01', 'p09', 'p05', 'p12'] as $p)
                            <img src="{{ asset("img/people/thumb/$p.webp") }}" alt="" width="40" height="40" loading="lazy" class="size-10 rounded-control border-2 border-cloud object-cover">
                        @endforeach
                    </div>
                    <blockquote class="mt-4 text-base leading-relaxed font-medium">“Seru banget, beli kuota sekalian bikin tim sekolahku juara.”</blockquote>
                    <p class="mt-2 text-sm text-ink-3">Raka, 17 tahun, pelajar</p>
                </div>
            </div>
            <div class="grid gap-5 md:col-span-2 lg:col-span-1">
                <div class="flex min-h-[220px] flex-col justify-between rounded-card bg-navy p-6 text-white">
                    <div class="flex items-center justify-between">
                        <img src="{{ asset('img/byvote-logo-on-blue.svg') }}" alt="" width="80" height="40" loading="lazy" class="h-9 w-auto">
                        <span class="grid size-8 place-items-center rounded-control bg-yellow text-navy"><x-icon name="arrow-up-right" size="16" /></span>
                    </div>
                    <div>
                        <p class="text-sm text-white/75">Suara tersalurkan</p>
                        <p class="text-4xl font-bold tabular-nums">{{ angka_ringkas($stats['votes']) }}</p>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-4 rounded-card bg-yellow p-5">
                    <div><p class="text-xs font-medium">Ballot mulai</p><p class="text-2xl font-bold">Rp 2.000</p></div>
                    <a href="{{ route('shop', ['tab' => 'ballot']) }}" class="btn btn-dark btn-sm">Beli Ballot <x-icon name="arrow-up-right" size="14" /></a>
                </div>
            </div>
        </div>
    </section>

    {{-- EVENT BERLANGSUNG --}}
    <section class="bg-cloud py-20 sm:py-28">
        <div class="container-page">
            <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                <x-section-heading eyebrow="Sedang berlangsung">
                    Arena yang lagi <em>seru</em>
                    <x-slot:lead>Pilih event, masuk arena, dan dukung kandidat favoritmu sebelum voting ditutup.</x-slot:lead>
                </x-section-heading>
                <a href="{{ route('events.index') }}" class="btn btn-outline shrink-0">Lihat semua event <x-icon name="arrow-up-right" size="16" /></a>
            </div>
            <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($events as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- CARA KERJA --}}
    <section id="cara-kerja" class="container-page scroll-mt-24 py-20 sm:py-28">
        <x-section-heading eyebrow="Cara kerja" :center="true">
            Tiga langkah ke <em>suara</em> pertamamu
            <x-slot:lead>Beli produk by.U, suara masuk ke dompet, lalu dukung jagoanmu kapan saja.</x-slot:lead>
        </x-section-heading>
        <ol class="mt-12 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['store', 'Beli produk by.U', 'Kartu perdana, paket kuota, atau ballot. Semua pembelian memberi minimal 2 suara.', 'bg-blue-50 text-blue-deep'],
                ['wallet', 'Suara masuk Dompet', 'Suara terkumpul di Dompet Suara dan berlaku 90 hari. Yang paling lama dipakai lebih dulu.', 'bg-yellow-50 text-[#8a6d00]'],
                ['heart', 'Dukung & pantau live', 'Bagi suara ke kandidat mana pun, tulis pesan semangat, lalu lihat klasemen naik secara live.', 'bg-pink-50 text-pink-deep'],
            ] as $i => [$icon, $title, $desc, $tone])
                <li class="card p-6">
                    <div class="flex items-center justify-between">
                        <span class="grid size-12 place-items-center rounded-control {{ $tone }}"><x-icon :name="$icon" size="22" /></span>
                        <span class="text-sm font-semibold text-ink-3">Langkah {{ $i + 1 }}</span>
                    </div>
                    <h3 class="mt-6 text-lg font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-2">{{ $desc }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- DAPATKAN SUARA --}}
    <section class="bg-cloud py-20 sm:py-28">
        <div class="container-page">
            <x-section-heading eyebrow="Dapatkan suara" :center="true">
                Beli yang kamu <em>butuh</em>, dapat <em>suara</em>
                <x-slot:lead>Setiap pembelian = minimal 2 suara. Harga dan kuota di bawah adalah contoh untuk prototipe.</x-slot:lead>
            </x-section-heading>
            <div class="mt-12 grid items-center gap-5 md:grid-cols-3">
                @foreach ($featured as $p)
                    <x-product-card :product="$p" :highlight="$p->is_featured" />
                @endforeach
            </div>

            <div class="mt-10 flex flex-col gap-6 rounded-card bg-navy p-6 text-white sm:p-10 lg:flex-row lg:items-center">
                <div class="lg:max-w-md">
                    <h2 class="text-3xl font-semibold tracking-tight">Cuma mau <em>vote</em>?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-white/80">Beli ballot mulai Rp 2.000 untuk 2 suara. Tanpa kuota, langsung masuk Dompet Suara.</p>
                </div>
                <div class="grid flex-1 grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($ballots as $b)
                        <a href="{{ route('checkout.create', $b) }}" @class(['rounded-card px-3 py-3 text-center transition-colors', 'bg-yellow text-navy' => $b->is_featured, 'bg-navy-700 hover:bg-navy-600' => ! $b->is_featured])>
                            <span class="block text-2xl font-bold">{{ $b->vote_reward }}</span>
                            <span @class(['block text-xs', 'text-white/75' => ! $b->is_featured])>{{ $b->formattedPrice() }}</span>
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('shop', ['tab' => 'ballot']) }}" class="btn btn-primary btn-lg shrink-0">Beli Ballot <x-icon name="arrow-up-right" size="18" /></a>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="container-page grid gap-10 py-20 sm:py-28 lg:grid-cols-2">
        <div>
            <x-section-heading eyebrow="FAQ">
                Pertanyaan yang sering <em>ditanya</em>
                <x-slot:lead>Belum ketemu jawabannya? Lihat panduan lengkap di halaman bantuan.</x-slot:lead>
            </x-section-heading>
            <a href="{{ route('help') }}" class="btn btn-dark mt-6">Pusat bantuan <x-icon name="arrow-up-right" size="16" /></a>
        </div>
        @include('partials.faq')
    </section>

    {{-- CTA --}}
    <section class="container-page">
        <div class="relative overflow-hidden rounded-card bg-gradient-to-br from-blue-deep to-blue px-6 py-14 text-center text-white sm:py-20">
            <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" loading="lazy" class="absolute right-4 -bottom-6 hidden w-52 lg:block">
            <img src="{{ asset('img/illus/sim-card.webp') }}" alt="" width="151" height="171" loading="lazy" class="absolute top-8 left-8 hidden w-24 -rotate-12 lg:block">
            <h2 class="h-section relative mx-auto max-w-xl">Suaramu <em>berarti</em>. Mulai dukung hari ini.</h2>
            <p class="relative mt-4 text-base text-white">Gratis 2 suara sambutan untuk nomor by.U baru.</p>
            <div class="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Daftar gratis <x-icon name="arrow-up-right" size="18" /></a>
                <a href="{{ route('events.index') }}" class="btn btn-lg border border-white bg-white text-navy hover:bg-cloud">Lihat event</a>
            </div>
        </div>
    </section>
</x-layouts.app>
