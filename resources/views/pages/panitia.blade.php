<x-layouts.app title="Dashboard Panitia">
    <section class="container-page pt-12">
        <p class="eyebrow">Dashboard panitia</p>
        <h1 class="h-section mt-3">Pantau event <em>kamu</em></h1>

        @if ($events->isEmpty())
            <div class="card mt-8 p-8 text-center text-ink-2">Belum ada event yang kamu kelola.</div>
        @else
            <nav class="mt-8 flex gap-3 overflow-x-auto pb-1" aria-label="Pilih event">
                @foreach ($events as $e)
                    <a href="{{ route('panitia.index', ['event' => $e->slug]) }}" @if($event->is($e)) aria-current="page" @endif
                       @class(['shrink-0 rounded-card border px-4 py-3', 'border-navy bg-navy text-white' => $event->is($e), 'border-line bg-white' => ! $event->is($e)])>
                        <span class="block text-sm font-semibold">{{ $e->name }}</span>
                        <span @class(['block text-xs', 'text-white/75' => $event->is($e), 'text-ink-3' => ! $event->is($e)])>{{ $e->statusLabel() }} · {{ angka($e->votes_total ?? 0) }} suara</span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-6 grid gap-4 sm:grid-cols-4">
                @foreach ([['Total suara', angka($event->votes_total ?? 0)], ['Kategori', $event->categories_count], ['Kandidat', $event->candidates_count], ['Status', $event->statusLabel()]] as [$l, $v])
                    <div class="card p-5"><p class="text-sm text-ink-3">{{ $l }}</p><p class="mt-1 text-2xl font-bold tabular-nums">{{ $v }}</p></div>
                @endforeach
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                <section class="card p-6" aria-labelledby="chart-title">
                    <div class="flex items-center justify-between">
                        <h2 id="chart-title" class="text-lg font-semibold">Suara per jam (24 jam terakhir)</h2>
                    </div>
                    @php $maxH = max(1, $hourly->max('value')); @endphp
                    <div class="mt-6 flex h-48 items-end gap-1" role="img" aria-label="Grafik batang suara per jam, tertinggi {{ $maxH }} suara">
                        @foreach ($hourly as $h)
                            <div class="group relative flex flex-1 flex-col items-center justify-end">
                                <span class="w-full rounded-t-[4px] bg-blue transition-colors group-hover:bg-blue-deep" style="height: {{ max(2, $h['value'] / $maxH * 176) }}px" title="{{ $h['label'] }}:00 · {{ $h['value'] }} suara"></span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between text-[11px] text-ink-3"><span>{{ $hourly->first()['label'] ?? '' }}:00</span><span>sekarang</span></div>
                </section>
                <section class="card p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold">Klasemen</h2>
                        <a href="{{ route('panitia.export', $event) }}" class="btn btn-outline btn-sm"><x-icon name="download" size="15" />Ekspor CSV</a>
                    </div>
                    @foreach ($standings as $cat => $rows)
                        <h3 class="mt-5 text-sm font-semibold text-ink-3">{{ $cat }}</h3>
                        <ol class="mt-2 space-y-1.5 text-sm">
                            @foreach ($rows->take(5) as $i => $c)
                                <li class="flex justify-between gap-3"><span><span class="text-ink-3">{{ $i + 1 }}.</span> {{ $c->name }}</span><span class="font-semibold tabular-nums">{{ angka($c->votes_count) }}</span></li>
                            @endforeach
                        </ol>
                    @endforeach
                </section>
            </div>
        @endif
    </section>
</x-layouts.app>
