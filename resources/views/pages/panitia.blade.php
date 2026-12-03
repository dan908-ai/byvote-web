<x-layouts.app title="Dashboard Panitia" :bare="true">
    @php
        $nav = $events->map(fn ($e) => [route('panitia.index', ['event' => $e->slug]), $e->name, 'calendar', $event?->is($e), 0])->all();
    @endphp
    <x-admin-shell role="panitia" eyebrow="Panitia" :nav="$nav" title="Pantau event <em>kamu</em>">
        @if ($events->isEmpty())
            <div class="card p-8 text-center text-ink-2">Belum ada event yang kamu kelola.</div>
        @else

            <h2 class="text-xl font-semibold">{{ $event->name }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-4">
                @foreach ([['Total suara', angka($event->votes_total ?? 0)], ['Kategori', $event->categories_count], ['Kandidat', $event->candidates_count], ['Status', $event->statusLabel()]] as [$l, $v])
                    <div class="card p-5" data-reveal><p class="text-sm text-ink-3">{{ $l }}</p><p class="mt-1 text-2xl font-bold tabular-nums">{{ $v }}</p></div>
                @endforeach
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
<x-bar-chart :points="$hourly->map(fn ($h) => ['label' => $h['label'].'.00', 'value' => $h['value']])" title="Suara masuk per jam" caption="Suara yang masuk ke event ini dalam 24 jam terakhir, dikelompokkan per jam." x-label="Jam (WIB)" :label-every="4" peak-label="Jam teramai" class="self-start" data-reveal />
                <section class="card p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div><h2 class="text-lg font-semibold">Klasemen</h2><p class="mt-1 text-sm text-ink-2">5 teratas per kategori, persen dari total kategori.</p></div>
                        <a href="{{ route('panitia.export', $event) }}" class="btn btn-outline btn-sm"><x-icon name="download" size="15" />Ekspor CSV</a>
                    </div>
                    @foreach ($standings as $cat => $rows)
                        <h3 class="mt-5 text-sm font-semibold text-ink-3">{{ $cat }}</h3>
                        <ol class="mt-2 space-y-3 text-sm" data-grow>
                            @foreach ($rows->take(5) as $i => $c)
                                @php $catTotal = max(1, $rows->sum('votes_count')); $pct = round($c->votes_count / $catTotal * 100); @endphp
                                <li>
                                    <div class="flex justify-between gap-3"><span><span class="text-ink-3">{{ $i + 1 }}.</span> {{ $c->name }}</span><span class="tabular-nums"><b>{{ angka($c->votes_count) }}</b> <span class="text-ink-3">({{ $pct }}%)</span></span></div>
                                    <div class="progress mt-1.5 h-1.5"><span @class(['bg-yellow' => $i === 0]) style="width:{{ $pct }}%"></span></div>
                                </li>
                            @endforeach
                        </ol>
                    @endforeach
                </section>
            </div>
        @endif
    </x-admin-shell>
</x-layouts.app>
