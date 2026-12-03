@props(['points', 'title', 'caption', 'unit' => 'suara', 'xLabel' => null, 'labelEvery' => 1, 'peakLabel' => 'Puncak'])
@php
    // Grafik batang yang mudah dibaca: sumbu Y dengan angka bulat, garis bantu, label X, tooltip, dan ringkasan.
    $points = collect($points)->values();
    $values = $points->pluck('value');
    $max = max(1, (int) $values->max());
    $raw = $max / 4;
    $mag = 10 ** floor(log10(max(1, $raw)));
    $step = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($x) => $x >= $raw);
    $top = max(4, (int) ceil($step * 4));
    $ticks = collect(range(4, 0))->map(fn ($i) => (int) round($top / 4 * $i));
    $total = (int) $values->sum();
    $peakIdx = $values->search($values->max());
    $avg = $points->count() ? round($total / $points->count()) : 0;
@endphp
<section {{ $attributes->merge(['class' => 'card p-6']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold">{{ $title }}</h2>
            <p class="mt-1 text-sm text-ink-2">{{ $caption }}</p>
        </div>
        {{ $badge ?? '' }}
    </div>

    <dl class="mt-5 grid grid-cols-3 gap-3">
        @foreach ([['Total', angka($total).' '.$unit], ['Rata-rata', angka($avg).' '.$unit], [$peakLabel, $points[$peakIdx]['label'] ?? '-']] as $i => [$k, $v])
            <div @class(['rounded-control px-3 py-2.5', 'bg-blue-50' => $i === 0, 'bg-cloud' => $i > 0])>
                <dt class="text-xs text-ink-2">{{ $k }}</dt>
                <dd class="mt-0.5 text-base font-semibold tabular-nums">{{ $v }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid grid-cols-[auto_1fr] gap-x-3">
        {{-- Sumbu Y --}}
        <div class="relative h-56 text-right text-[11px] text-ink-3 tabular-nums" aria-hidden="true">
            <span class="invisible block h-0 overflow-hidden">{{ angka($top) }}</span>
            @foreach ($ticks as $i => $t)
                <span class="absolute right-0 -translate-y-1/2" style="top:{{ $i * 25 }}%">{{ angka($t) }}</span>
            @endforeach
        </div>
        {{-- Area grafik --}}
        <div class="relative h-56" role="img" aria-label="{{ $title }}. Total {{ angka($total) }} {{ $unit }}, tertinggi pada {{ $points[$peakIdx]['label'] ?? '-' }}.">
            @foreach ($ticks as $i => $t)
                <span @class(['absolute inset-x-0 border-t', 'border-line' => $i < 4, 'border-ink-3/40' => $i === 4]) style="top:{{ $i * 25 }}%"></span>
            @endforeach
            <div class="absolute inset-0 flex items-end gap-[3px] sm:gap-1.5">
                @foreach ($points as $i => $p)
                    @php $h = $p['value'] / $top * 100; $isPeak = $i === $peakIdx && $p['value'] > 0; $isLast = $loop->last; $n = $points->count(); $edge = $i < $n * 0.2 ? 'left-0' : ($i >= $n * 0.8 ? 'right-0' : 'left-1/2 -translate-x-1/2'); $tipAt = min(max(1, $h), 62); @endphp
                    <div class="group relative flex h-full flex-1 items-end" tabindex="0" aria-label="{{ $p['label'] }}: {{ angka($p['value']) }} {{ $unit }}">
                        <span @class(['bar-grow block w-full rounded-t-[4px] transition-colors', 'bg-blue' => $isPeak || $isLast, 'bg-blue/30 group-hover:bg-blue/60 group-focus:bg-blue/60' => ! $isPeak && ! $isLast]) style="height:{{ max(1, $h) }}%;--i:{{ $i }}"></span>
                        <span class="pointer-events-none absolute {{ $edge }} z-10 rounded-control bg-navy px-2.5 py-1.5 text-center text-[11px] whitespace-nowrap text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus:opacity-100" style="bottom:calc({{ $tipAt }}% + 8px)">
                            <span class="block text-white/70">{{ $p['label'] }}</span><b class="text-sm tabular-nums">{{ angka($p['value']) }}</b> {{ $unit }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
        {{-- Label sumbu X --}}
        <div class="col-start-2 mt-2 flex gap-[3px] text-[11px] text-ink-3 tabular-nums sm:gap-1.5" aria-hidden="true">
            @foreach ($points as $i => $p)
                <span class="flex-1 text-center">{{ ($i % $labelEvery === 0 || $loop->last) ? $p['label'] : '' }}</span>
            @endforeach
        </div>
        @if ($xLabel)<p class="col-start-2 mt-1 text-center text-xs text-ink-3">{{ $xLabel }}</p>@endif
    </div>

    <div class="mt-4 flex flex-wrap gap-4 text-xs text-ink-2">
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] bg-blue"></span>Tertinggi &amp; terbaru</span>
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] bg-blue/30"></span>Lainnya</span>
        <span class="text-ink-3">Arahkan kursor ke batang untuk detail.</span>
    </div>
</section>
