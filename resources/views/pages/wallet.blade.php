<x-layouts.app title="Dompet Suara">
    <section class="container-page pt-12">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="eyebrow">Dompet Suara</p>
                <h1 class="h-section mt-3">Suaramu, <em>siap</em> dipakai</h1>
                <p class="lead mt-3 max-w-xl">Semua suara dari kartu, paket, dan ballot terkumpul di sini. Bagi bebas ke kandidat mana pun.</p>
            </div>
            <a href="{{ route('shop') }}" class="btn btn-outline shrink-0">Tambah suara</a>
        </div>

        <div class="mt-8 grid gap-5 lg:grid-cols-[1.15fr_1fr]">
            <div class="relative overflow-hidden rounded-card bg-gradient-to-br from-blue to-blue-deep p-6 text-white sm:p-8">
                <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" class="float absolute -right-4 -bottom-6 w-40 sm:w-56">
                <p class="flex items-center gap-2 text-sm font-medium"><x-icon name="wallet" size="16" />Saldo suara</p>
                <p class="mt-3 text-6xl font-bold tracking-tight tabular-nums"><span data-count-up="{{ $balance }}">{{ angka($balance) }}</span> <span class="ml-1 text-lg font-medium tracking-normal">suara siap dipakai</span></p>
                @if ($expiringSoon > 0)
                    <p class="mt-4 inline-flex items-center gap-2 rounded-control bg-yellow px-3 py-1.5 text-xs font-semibold text-navy"><x-icon name="clock" size="13" />{{ $expiringSoon }} suara berakhir dalam 7 hari</p>
                @endif
                <div class="relative mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('events.index', ['status' => 'buka']) }}" class="btn btn-primary">Pakai Suara</a>
                    <a href="{{ route('shop') }}" class="btn border border-white bg-white text-navy hover:bg-cloud">Tambah Suara</a>
                </div>
            </div>
            <div class="grid gap-4">
                @foreach ([
                    ['ticket.webp', 'bg-pink-50', 'Didapat bulan ini', angka($monthIn), 'dari kartu, paket, dan ballot'],
                    ['heart.webp', 'bg-blue-50', 'Diberikan bulan ini', angka($monthOut), 'untuk '.$monthCandidates.' kandidat'],
                    ['hourglass.svg', 'bg-yellow-50', 'Segera berakhir', angka($expiringSoon), 'dalam 7 hari ke depan'],
                ] as [$img, $tile, $label, $num, $note])
                    <div class="card flex items-center gap-4 p-4 sm:p-5">
                        <span class="grid size-16 shrink-0 place-items-center rounded-control {{ $tile }}"><img src="{{ asset('img/illus/'.$img) }}" alt="" width="44" height="44" class="size-11 object-contain" loading="lazy"></span>
                        <div class="min-w-0">
                            <p class="text-sm text-ink-2">{{ $label }}</p>
                            <p class="mt-0.5 text-2xl leading-tight font-bold tabular-nums">{{ $num }} <span class="text-sm font-medium text-ink-2">suara</span></p>
                            <p class="text-xs text-ink-3">{{ $note }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
            <section class="card p-5 sm:p-6" aria-labelledby="riwayat" data-reveal>
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <h2 id="riwayat" class="text-lg font-semibold">Riwayat suara</h2>
                    <nav class="tabs" aria-label="Filter riwayat">
                        @foreach (['semua' => 'Semua', 'masuk' => 'Masuk', 'keluar' => 'Keluar'] as $k => $l)
                            <a href="{{ route('wallet', ['filter' => $k === 'semua' ? null : $k]) }}" class="tab !min-h-9" @if($filter === $k) aria-current="page" @endif>{{ $l }}</a>
                        @endforeach
                    </nav>
                </div>
                <ul class="mt-4 divide-y divide-line">
                    @forelse ($history as $h)
                        <li class="flex items-center gap-3 py-3.5">
                            @php [$hi, $ht] = $h['type'] === 'out' ? ['heart.webp', 'bg-blue-50'] : ($h['source'] === 'bonus' ? ['star.webp', 'bg-yellow-50'] : ['ticket.webp', 'bg-pink-50']); @endphp
                            <span class="grid size-11 shrink-0 place-items-center rounded-control {{ $ht }}"><img src="{{ asset('img/illus/'.$hi) }}" alt="" width="28" height="28" class="size-7 object-contain" loading="lazy"></span>
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold">{{ $h['label'] }}</p><p class="text-xs text-ink-3">{{ $h['at']->translatedFormat('j M Y · H:i') }}</p></div>
                            <span @class(['text-sm font-semibold tabular-nums', 'text-success' => $h['type'] === 'in'])>{{ $h['type'] === 'in' ? '+' : '−' }}{{ angka($h['amount']) }} suara</span>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-ink-3">Belum ada riwayat.</li>
                    @endforelse
                </ul>
            </section>
            <div class="space-y-6">
                @if ($expiringSoon > 0)
                    <div class="rounded-card border border-yellow bg-yellow-50 p-5">
                        <p class="flex items-center gap-2 text-sm font-semibold text-[#8a6d00]"><img src="{{ asset('img/illus/hourglass.svg') }}" alt="" width="22" height="22" class="size-[22px]">Segera kedaluwarsa</p>
                        <p class="mt-2 text-sm">{{ $expiringSoon }} suara kamu berakhir dalam 7 hari. Yuk pakai sekarang.</p>
                        <a href="{{ route('events.index', ['status' => 'buka']) }}" class="btn btn-dark btn-sm mt-4 w-full">Pakai sekarang</a>
                    </div>
                @endif
                <section class="card p-5">
                    <h2 class="text-lg font-semibold">Event yang sedang buka</h2>
                    <ul class="mt-3 space-y-1">
                        @forelse ($openEvents as $e)
                            <li>
                                <a href="{{ route('events.show', $e) }}" class="flex min-h-14 items-center gap-3 rounded-control px-2 hover:bg-cloud">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-control bg-blue-50"><img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="28" height="28" class="size-7 object-contain" loading="lazy"></span>
                                    <span class="flex-1"><span class="block text-sm font-semibold">{{ $e->name }}</span><span class="block text-xs text-pink-deep">Tutup dalam {{ $e->end_at->diffForHumans(['parts' => 2, 'short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</span></span>
                                    <x-icon name="chevron-right" size="18" class="text-ink-3" />
                                </a>
                            </li>
                        @empty
                            <li class="text-sm text-ink-3">Belum ada event yang buka.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </section>
</x-layouts.app>
