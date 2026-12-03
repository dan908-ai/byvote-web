<x-layouts.app title="Dapatkan Suara" description="Beli kartu perdana, paket by.U, atau ballot. Setiap pembelian memberi minimal 2 suara.">
    {{-- Header (Figma D07) --}}
    <section class="container-page pt-12 sm:pt-16">
        <div class="flex flex-col justify-between gap-8 lg:flex-row lg:items-end">
            <div class="max-w-[640px]">
                <p class="eyebrow">Dapatkan Suara</p>
                <h1 class="h-section mt-4">Beli yang kamu <em>butuh</em>, dapat <em>suara</em></h1>
                <p class="lead mt-4">Kartu perdana, paket kuota, atau ballot. Setiap transaksi sukses memberi minimal 2 suara yang langsung masuk Dompet Suara.</p>
            </div>
            @if (! is_null($balance))
                <a href="{{ route('wallet') }}" class="lift w-full rounded-card bg-yellow p-5 sm:w-[260px]">
                    <p class="text-xs font-medium">Saldo Dompet Suara</p>
                    <p class="mt-1 text-[40px] leading-none font-bold"><span data-count-up="{{ $balance }}">{{ angka($balance) }}</span> <span class="text-sm font-medium">suara</span></p>
                </a>
            @else
                <a href="{{ route('login') }}" class="lift w-full rounded-card bg-yellow p-5 sm:w-[260px]">
                    <p class="text-xs font-medium">Nomor by.U baru?</p>
                    <p class="mt-1 text-2xl font-bold">+2 suara sambutan</p>
                    <p class="mt-1 text-xs">Masuk dulu untuk klaim.</p>
                </a>
            @endif
        </div>

        <nav class="mt-8 inline-flex flex-wrap gap-1 rounded-control border border-line bg-white p-1" aria-label="Jenis produk">
            @foreach ([['kartu', 'Kartu Perdana', '+2'], ['paket', 'Paket by.U', '2–10'], ['ballot', 'Ballot', '2–100']] as [$key, $label, $hint])
                <a href="#{{ $key }}" @class(['tab gap-2', 'bg-navy !text-white' => $key === ($focus ?? 'paket')])>{{ $label }}
                    <span @class(['rounded-[4px] px-1.5 py-0.5 text-[11px]', 'bg-blue-deep text-white' => $key === ($focus ?? 'paket'), 'text-ink-3' => $key !== ($focus ?? 'paket')])>{{ $hint }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    {{-- Paket --}}
    <section id="paket" class="container-page scroll-mt-24 py-16 sm:py-20">
        <div data-reveal>
            <h2 class="h-section">Paket <em>by.U</em></h2>
            <p class="mt-2 text-ink-2">Kuota tetap kepakai, suara ikut bertambah. Makin besar paket, makin banyak suara.</p>
        </div>
        <div class="mt-10 grid items-center gap-5 md:grid-cols-3">
            @foreach ($paket as $p)
                <div data-reveal style="--i:{{ $loop->index }}"><x-product-card :product="$p" :highlight="$p->is_featured" /></div>
            @endforeach
        </div>
    </section>

    {{-- Ballot --}}
    <section id="ballot" class="scroll-mt-24 bg-navy py-16 text-white sm:py-24">
        <div class="container-page">
            <div data-reveal>
                <p class="eyebrow !text-[#7fd0f5]">Ballot</p>
                <h2 class="h-section mt-4">Cuma mau <em>vote</em>? Ambil ballot.</h2>
                <p class="mt-3 text-white/80">Tanpa produk, langsung jadi suara. Cocok buat dukungan cepat di menit terakhir.</p>
            </div>
            @php $base = optional($ballots->first())->price / max(1, optional($ballots->first())->vote_reward); @endphp
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($ballots as $b)
                    @php $save = $base ? (int) round(100 - ($b->price / $b->vote_reward) / $base * 100) : 0; @endphp
                    <article @class(['lift flex flex-col rounded-card p-6', 'bg-yellow text-navy' => $b->is_featured, 'bg-navy-700' => ! $b->is_featured]) data-reveal style="--i:{{ $loop->index }}">
                        <div class="h-6">
                            @if ($b->is_featured)<span class="badge bg-navy text-white">Paling laris</span>
                            @elseif ($save > 0)<span class="badge badge-dot bg-yellow text-navy">Hemat {{ $save }}%</span>
                            @else<span class="text-sm font-medium text-white/80">{{ $b->name }}</span>@endif
                        </div>
                        <p class="mt-6 flex items-baseline gap-2"><span class="text-[56px] leading-none font-semibold tabular-nums">{{ $b->vote_reward }}</span><span @class(['text-sm', 'text-white/75' => ! $b->is_featured])>suara</span></p>
                        <p class="mt-3 text-xl font-bold">{{ $b->formattedPrice() }}</p>
                        <a href="{{ route('checkout.create', $b) }}" @class(['btn btn-sm mt-6 w-fit', 'btn-dark' => $b->is_featured, 'btn-primary' => ! $b->is_featured])>Beli ballot</a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Kartu perdana --}}
    @if ($main = $kartu->first())
        <section id="kartu" class="container-page grid scroll-mt-24 items-center gap-10 py-16 sm:py-24 lg:grid-cols-2 lg:gap-14">
            <div class="grid h-[340px] place-items-center overflow-hidden rounded-card bg-gradient-to-b from-[#2fb5ec] to-[#c9eefc] sm:h-[420px]" data-reveal="left">
                <img src="{{ asset('img/illus/sim-card.webp') }}" alt="" width="152" height="172" loading="lazy" class="float w-[220px] sm:w-[300px]" style="--r:-6deg">
            </div>
            <div data-reveal="right">
                <p class="eyebrow">Kartu Perdana</p>
                <h2 class="h-section mt-4">Nomor baru, <em>suara</em> pertama</h2>
                <p class="mt-3 max-w-md text-ink-2">Pilih nomor by.U favoritmu. Setelah aktif, akunmu langsung dapat 2 suara sambutan.</p>
                <fieldset class="mt-6">
                    <legend class="label">Pilih nomor <span class="font-normal text-ink-3">(contoh)</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['0851-2026-0707', '0851-8888-2410', '0851-1212-3030', '0851-7777-0526'] as $n)
                            <label class="cursor-pointer">
                                <input type="radio" name="nomor" value="{{ $n }}" class="peer sr-only" @checked($loop->first)>
                                <span class="inline-flex min-h-11 items-center gap-2 rounded-control border border-line bg-white px-3.5 text-sm font-medium tabular-nums transition-colors peer-checked:border-blue peer-checked:bg-blue-50 peer-focus-visible:ring-3 peer-focus-visible:ring-blue/30"><x-icon name="sim" size="15" />{{ $n }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="flex items-center gap-2"><span class="text-[28px] font-bold tabular-nums">{{ $main->formattedPrice() }}</span><span class="vote-chip"><x-icon name="ballot" size="13" />+{{ $main->vote_reward }} suara</span></p>
                        <p class="text-xs text-ink-3">termasuk kuota {{ $main->quota_label }}</p>
                    </div>
                    <a href="{{ route('checkout.create', $main) }}" class="btn btn-dark btn-lg">Beli kartu <x-icon name="arrow-up-right" size="18" /></a>
                </div>
                @foreach ($kartu->skip(1) as $alt)
                    <a href="{{ route('checkout.create', $alt) }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-blue-deep hover:underline">Atau {{ $alt->name }} · {{ $alt->formattedPrice() }} <x-icon name="arrow-up-right" size="14" /></a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Tabel konversi --}}
    <section class="container-page">
        <div class="card overflow-hidden p-6 sm:p-8" data-reveal>
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <h2 class="text-2xl font-semibold">Cara hitung suara</h2>
                <p class="text-xs text-ink-3">Suara masuk setelah pembayaran berhasil · berlaku 90 hari</p>
            </div>
            <div class="mt-6 overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead><tr class="bg-cloud text-left text-xs text-ink-3"><th class="rounded-l-control px-4 py-3 font-medium">Produk</th><th class="px-4 py-3 font-medium">Contoh harga</th><th class="rounded-r-control px-4 py-3 text-right font-medium">Suara didapat</th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach ([['Kartu perdana by.U', 'Rp 15.000', '2'], ['Paket ≤ Rp 30.000', 'Rp 25.000', '2'], ['Paket Rp 30.001 – 75.000', 'Rp 50.000', '5'], ['Paket > Rp 75.000', 'Rp 100.000', '10'], ['Ballot Starter / Fan / Super Fan / Ultimate', 'Rp 2.000 – 75.000', '2 / 10 / 50 / 100']] as [$a, $b, $c])
                            <tr><td class="px-4 py-3.5">{{ $a }}</td><td class="px-4 py-3.5 text-ink-2 tabular-nums">{{ $b }}</td><td class="px-4 py-3.5 text-right font-semibold text-blue-deep tabular-nums">{{ $c }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layouts.app>
