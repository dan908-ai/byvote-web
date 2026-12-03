<x-layouts.app title="Admin · Ringkasan" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" title="Ringkasan <em>platform</em>">
        <x-slot:actions>
            <a href="{{ route('admin.index', 'konversi') }}" class="btn btn-dark">Atur konversi <x-icon name="arrow-up-right" size="16" /></a>
        </x-slot:actions>

        {{-- KPI --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kpi as $i => [$label, $value, $icon, $fmt])
                <article class="card lift p-5" data-reveal style="--i:{{ $i }}">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-ink-2">{{ $label }}</p>
                        <span class="grid size-9 place-items-center rounded-control bg-blue-50 text-blue-deep"><x-icon :name="$icon" size="17" /></span>
                    </div>
                    <p class="mt-4 text-[32px] leading-none font-bold tracking-tight tabular-nums">
                        @if ($fmt === 'rp')<span class="text-lg font-semibold">Rp </span>@endif<span data-count-up="{{ $value }}">{{ angka($value) }}</span>
                    </p>
                </article>
            @endforeach
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
            {{-- Grafik suara 14 hari --}}
            @php $max = max(1, $chart->max('value')); @endphp
            <section class="card p-6" data-reveal>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Suara masuk, 14 hari terakhir</h2>
                    <span class="badge badge-live badge-dot bg-pink-50 text-pink-deep">Live</span>
                </div>
                <div class="mt-6 flex h-52 items-end gap-1.5 sm:gap-2" role="img" aria-label="Grafik batang suara per hari">
                    @foreach ($chart as $i => $bar)
                        <div class="group relative flex h-full flex-1 flex-col justify-end">
                            <span class="pointer-events-none absolute -top-1 left-1/2 -translate-x-1/2 -translate-y-full rounded-[4px] bg-navy px-1.5 py-0.5 text-[11px] whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100">{{ angka($bar['value']) }}</span>
                            <span class="bar-grow block rounded-t-[4px] {{ $loop->last ? 'bg-blue' : 'bg-blue/25 group-hover:bg-blue/50' }} transition-colors" style="height:{{ max(2, round($bar['value'] / $max * 100)) }}%;--i:{{ $i }}"></span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-[11px] text-ink-3 tabular-nums"><span>{{ $chart->first()['label'] }}</span><span>Hari ini</span></div>
            </section>

            {{-- Komposisi produk --}}
            @php $total = max(1, $mix->sum('n')); $colors = ['kartu' => 'bg-yellow', 'paket' => 'bg-blue', 'ballot' => 'bg-pink']; @endphp
            <section class="card p-6" data-reveal="right">
                <h2 class="text-lg font-semibold">Sumber suara</h2>
                <div class="mt-5 flex h-3 overflow-hidden rounded-[4px] bg-cloud">
                    @foreach ($mix as $m)<span class="{{ $colors[$m->type] ?? 'bg-navy' }}" style="width:{{ $m->n / $total * 100 }}%"></span>@endforeach
                </div>
                <ul class="mt-5 space-y-3 text-sm">
                    @forelse ($mix as $m)
                        <li class="flex items-center gap-3">
                            <span class="size-2.5 rounded-[2px] {{ $colors[$m->type] ?? 'bg-navy' }}"></span>
                            <span class="flex-1 capitalize">{{ $m->type }}</span>
                            <span class="text-ink-2 tabular-nums">{{ angka($m->n) }} trx</span>
                            <span class="w-24 text-right font-semibold tabular-nums">{{ angka($m->votes) }} suara</span>
                        </li>
                    @empty
                        <li class="text-ink-3">Belum ada transaksi.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="card p-6" data-reveal>
                <h2 class="text-lg font-semibold">Event teramai</h2>
                <ol class="mt-4 space-y-3">
                    @foreach ($topEvents as $e)
                        <li class="flex items-center gap-3 text-sm">
                            <span class="w-5 font-semibold text-ink-3 tabular-nums">{{ $loop->iteration }}</span>
                            <a href="{{ route('events.show', $e) }}" class="min-w-0 flex-1 truncate font-medium hover:text-blue-deep">{{ $e->name }}</a>
                            <span class="font-semibold tabular-nums">{{ angka((int) $e->votes) }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card p-6" data-reveal style="--i:1">
                <div class="flex items-center justify-between"><h2 class="text-lg font-semibold">Antrean moderasi</h2><a href="{{ route('admin.index', 'moderasi') }}" class="text-sm font-semibold text-blue-deep hover:underline">Buka</a></div>
                <ul class="mt-4 space-y-3">
                    @forelse ($queue as $m)
                        <li class="rounded-control bg-cloud p-3 text-sm"><p class="text-xs text-ink-3">{{ $m->user?->name }} → {{ $m->candidate->name }}</p><p class="mt-0.5 line-clamp-2">“{{ $m->message }}”</p></li>
                    @empty
                        <li class="text-sm text-ink-3">Tidak ada pesan menunggu.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6" data-reveal style="--i:2">
                <div class="flex items-center justify-between"><h2 class="text-lg font-semibold">Audit terbaru</h2><a href="{{ route('admin.index', 'audit') }}" class="text-sm font-semibold text-blue-deep hover:underline">Semua</a></div>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($logs as $l)
                        <li class="flex gap-3"><span class="w-11 shrink-0 text-ink-3 tabular-nums">{{ $l->created_at->format('H.i') }}</span><span class="min-w-0"><span class="block truncate">{{ \App\Support\AuditText::describe($l) }}</span><span class="text-xs text-ink-3">{{ $l->user?->name ?? 'sistem' }}</span></span></li>
                    @endforeach
                </ul>
            </section>
        </div>
    </x-admin-shell>
</x-layouts.app>
