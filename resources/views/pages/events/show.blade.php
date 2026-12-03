@php
    $status = $event->status();
    $tabUrl = fn ($t) => route('events.show', ['event' => $event, 'kategori' => $active?->id, 'tab' => $t === 'arena' ? null : $t]);
@endphp
<x-layouts.app :title="$event->name" :description="\Illuminate\Support\Str::limit($event->description, 150)">
    <section class="container-page pt-6">
        {{-- Header event --}}
        <div class="relative overflow-hidden rounded-card">
            <x-event-banner :event="$event" :fill="true" />
            <div class="relative grid min-h-[300px] gap-6 bg-gradient-to-r from-navy/45 via-navy/15 to-transparent p-6 text-white sm:p-10 lg:grid-cols-[1fr_auto] lg:items-end">
                <div class="max-w-2xl">
                    <x-status-badge :event="$event" />
                    <h1 class="mt-4 text-4xl leading-[1.05] font-semibold tracking-[-0.03em] sm:text-5xl">{{ $event->name }}</h1>
                    <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-white">
                        <li class="flex items-center gap-1.5"><x-icon name="users" size="16" />{{ $event->organizer }}</li>
                        <li class="flex items-center gap-1.5"><x-icon name="pin" size="16" />{{ $event->location }}</li>
                        <li class="flex items-center gap-1.5"><x-icon name="calendar" size="16" />{{ $event->periodLabel() }}</li>
                    </ul>
                </div>
                @if ($status !== 'selesai')
                    <div class="rounded-card bg-navy/90 p-4 backdrop-blur" data-countdown="{{ ($status === 'buka' ? $event->end_at : $event->start_at)->timestamp }}">
                        <p class="flex items-center gap-2 text-sm font-medium"><x-icon name="clock" size="16" class="text-yellow" />{{ $status === 'buka' ? 'Voting berakhir dalam' : 'Voting dibuka dalam' }}</p>
                        <div class="mt-3 flex items-center gap-2 text-center" role="timer" aria-live="off">
                            @foreach (['d' => 'Hari', 'h' => 'Jam', 'm' => 'Menit', 's' => 'Detik'] as $k => $l)
                                <div class="w-16 overflow-hidden rounded-control bg-navy-700 py-2">
                                    <span @class(['block text-2xl font-bold tabular-nums', 'text-yellow' => $k === 's']) data-{{ $k }}>--</span><span class="text-[11px]">{{ $l }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="rounded-card bg-navy/90 p-4 text-sm">
                        <p class="font-semibold">Voting sudah ditutup</p>
                        <p class="mt-1 text-white/80">{{ $event->announced_at ? 'Hasil diumumkan '.$event->announced_at->translatedFormat('j F Y') : 'Hasil final sedang dihitung.' }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Tab halaman --}}
        <div class="mt-8 flex flex-col gap-4 border-b border-line sm:flex-row sm:items-end sm:justify-between">
            <nav class="-mb-px flex gap-6" aria-label="Bagian event">
                @foreach (['info' => 'Info', 'arena' => 'Arena', 'klasemen' => 'Klasemen'] as $t => $label)
                    <a href="{{ $tabUrl($t) }}" @if($tab === $t) aria-current="page" @endif
                       @class(['border-b-2 pb-3 text-sm font-semibold', 'border-blue text-navy' => $tab === $t, 'border-transparent text-ink-3 hover:text-navy' => $tab !== $t])>{{ $label }}</a>
                @endforeach
            </nav>
            <button type="button" class="btn btn-outline btn-sm mb-3 self-start" data-share data-title="{{ $event->name }} di by.vote" data-url="{{ route('events.show', $event) }}">
                <x-icon name="share" size="15" />Bagikan
            </button>
        </div>

        @if ($tab === 'info')
            <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                <div class="card p-6 sm:p-8">
                    <h2 class="text-xl font-semibold">Tentang event</h2>
                    <p class="mt-3 leading-relaxed text-ink-2">{{ $event->description }}</p>
                    <h2 class="mt-8 text-xl font-semibold">Aturan</h2>
                    <ul class="mt-3 space-y-2.5 text-ink-2">
                        @foreach (preg_split('/\R/', (string) $event->rules) as $rule)
                            @if (trim($rule) !== '')<li class="flex gap-2.5"><x-icon name="check" size="18" class="mt-0.5 text-success" />{{ $rule }}</li>@endif
                        @endforeach
                    </ul>
                </div>
                <dl class="card grid gap-5 p-6 text-sm sm:p-8">
                    <div><dt class="text-ink-3">Penyelenggara</dt><dd class="mt-1 font-semibold">{{ $event->organizer }}</dd></div>
                    <div><dt class="text-ink-3">Lokasi</dt><dd class="mt-1 font-semibold">{{ $event->location }}</dd></div>
                    <div><dt class="text-ink-3">Periode voting</dt><dd class="mt-1 font-semibold">{{ $event->start_at->translatedFormat('j F Y, H:i') }} – {{ $event->end_at->translatedFormat('j F Y, H:i') }} WIB</dd></div>
                    <div><dt class="text-ink-3">Kategori</dt><dd class="mt-1 font-semibold">{{ $categories->pluck('name')->join(', ') }}</dd></div>
                </dl>
            </div>
        @else
            {{-- Kategori --}}
            <nav class="mt-6 flex gap-3 overflow-x-auto pb-1" aria-label="Kategori">
                @foreach ($categories as $cat)
                    <a href="{{ route('events.show', ['event' => $event, 'kategori' => $cat->id, 'tab' => $tab === 'arena' ? null : $tab]) }}"
                       @if($active?->id === $cat->id) aria-current="page" @endif
                       @class(['shrink-0 rounded-card border px-4 py-3 text-left', 'border-navy bg-navy text-white' => $active?->id === $cat->id, 'border-line bg-white hover:border-navy/30' => $active?->id !== $cat->id])>
                        <span class="block text-sm font-semibold">{{ $cat->name }}</span>
                        <span @class(['block text-xs', 'text-white/75' => $active?->id === $cat->id, 'text-ink-3' => $active?->id !== $cat->id])>{{ $cat->candidates_count }} kandidat · {{ angka_ringkas($cat->votes_total ?? 0) }} suara</span>
                    </a>
                @endforeach
            </nav>

            @if (session('vote_error'))
                <div class="mt-6 flex flex-col gap-3 rounded-card border border-pink/30 bg-pink-50 p-4 text-sm sm:flex-row sm:items-center sm:justify-between" role="alert">
                    <p class="font-medium text-navy">{{ session('vote_error') }}</p>
                    @if (session('vote_error_reason') === 'insufficient')
                        <a href="{{ route('checkout.create', ['product' => 'ballot-fan', 'kembali' => session('vote_error_candidate')]) }}" class="btn btn-dark btn-sm">Beli Ballot</a>
                    @endif
                </div>
            @endif

            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" @if($status === 'buka' && $active) data-live-url="{{ route('events.live', ['event' => $event, 'kategori' => $active->id]) }}" @endif>
                <div>
                    @if ($tab === 'klasemen')
                        <div class="card overflow-hidden">
                            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                                <h2 class="font-semibold">Klasemen {{ $active?->name }}</h2>
                                <p class="text-sm text-ink-3"><span class="font-semibold text-navy tabular-nums" data-total-votes>{{ angka($candidates->sum('votes_count')) }}</span> suara</p>
                            </div>
                            <ol data-rank-list>
                                @foreach ($ranked as $i => $c)
                                    @php $pct = round($c->votes_count / $total * 100); @endphp
                                    <li class="flex items-center gap-4 border-b border-line px-5 py-4 last:border-0" data-candidate="{{ $c->id }}">
                                        <span @class(['grid size-9 shrink-0 place-items-center rounded-control text-sm font-bold', 'bg-yellow' => $i === 0, 'bg-cloud' => $i > 0]) data-rank>{{ $i + 1 }}</span>
                                        <span class="size-12 shrink-0 overflow-hidden rounded-control bg-cloud"><x-candidate-photo :candidate="$c" :thumb="true" class="text-sm" /></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-baseline justify-between gap-3">
                                                <a href="{{ route('events.candidate', [$event, $c]) }}" class="truncate font-semibold hover:text-blue-deep">{{ $c->name }}</a>
                                                <span class="text-sm font-semibold tabular-nums" data-votes>{{ angka($c->votes_count) }} suara</span>
                                            </div>
                                            <div class="mt-1.5 flex items-center gap-3">
                                                <div class="progress"><span data-bar style="width: {{ $pct }}%" @class(['!bg-yellow' => $i === 0])></span></div>
                                                <span class="w-10 text-right text-xs text-ink-3 tabular-nums" data-pct>{{ $pct }}%</span>
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @else
                        <h2 class="sr-only">Kandidat {{ $active?->name }}</h2>
                        <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3">
                            @foreach ($ranked as $i => $c)
                                <div data-reveal style="--i:{{ $i % 3 }}"><x-candidate-card :candidate="$c" :event="$event" :rank="$i + 1" :total="$total" :my-votes="(int) ($myVotes[$c->id] ?? 0)" :eager="$i < 2" /></div>
                            @endforeach
                        </div>
                    @endif

                    <details class="card mt-6 p-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold [&::-webkit-details-marker]:hidden">
                            Aturan event: {{ \Illuminate\Support\Str::before((string) $event->rules, "\n") }}
                            <x-icon name="chevron-down" size="18" />
                        </summary>
                        <ul class="mt-3 space-y-2 text-sm text-ink-2">
                            @foreach (preg_split('/\R/', (string) $event->rules) as $rule)
                                @if (trim($rule) !== '')<li>• {{ $rule }}</li>@endif
                            @endforeach
                        </ul>
                    </details>
                </div>

                <aside class="space-y-5">
                    @if ($feed->isNotEmpty())
                        <div class="flex items-center gap-3 overflow-hidden rounded-card bg-navy py-2 pr-0 pl-2 text-xs text-white" aria-hidden="true">
                            <span class="badge badge-live badge-dot shrink-0">Vote masuk</span>
                            <div class="ticker relative flex-1 overflow-hidden">
                                <div class="ticker-track flex w-max gap-6 whitespace-nowrap">
                                    @foreach ([1, 2] as $_)
                                        @foreach ($feed as $v)
                                            <span><b class="text-yellow">+{{ $v->amount }}</b> untuk {{ $v->candidate->name }}</span>
                                        @endforeach
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                    <section class="card p-5" aria-labelledby="feed-title">
                        <div class="flex items-center justify-between">
                            <h2 id="feed-title" class="text-lg font-semibold">Feed dukungan</h2>
                            @if ($status === 'buka')<span class="badge badge-live badge-dot">LIVE</span>@endif
                        </div>
                        @forelse ($feed as $v)
                            <article class="enter mt-3 rounded-card bg-cloud p-3" style="--i:{{ $loop->index }}">
                                <div class="flex items-start gap-3">
                                    <x-avatar :user="$v->is_anonymous ? null : $v->user" :name="$v->supporterName()" :size="32" />
                                    <div class="min-w-0 flex-1 text-[13px]">
                                        <p><span class="font-semibold">{{ $v->supporterName() }}</span> <span class="text-ink-3">mendukung</span> <span class="font-semibold">{{ $v->candidate->name }}</span></p>
                                        <span class="vote-chip mt-1.5"><x-icon name="ballot" size="13" />+{{ $v->amount }}</span>
                                        @if ($v->message)<p class="mt-2 text-ink-2">“{{ $v->message }}”</p>@endif
                                        <p class="mt-1.5 text-xs text-ink-3">{{ $v->created_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <p class="mt-3 text-sm text-ink-3">Belum ada dukungan. Jadilah yang pertama!</p>
                        @endforelse
                    </section>

                    <section class="card p-5" aria-labelledby="top-title">
                        <h2 id="top-title" class="text-lg font-semibold">Top 10 pendukung</h2>
                        <ol class="mt-3 space-y-1">
                            @forelse ($topSupporters as $i => $s)
                                <li @class(['flex items-center gap-3 rounded-control px-2 py-2', 'bg-yellow-50' => $i === 0])>
                                    <span class="w-5 text-sm font-semibold text-ink-3 tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    <x-avatar :user="$s->user" :size="32" />
                                    <div class="min-w-0 flex-1 text-[13px]"><p class="truncate font-semibold">{{ $s->user->publicName() }}</p><p class="text-ink-3">{{ $s->times }} kali dukung</p></div>
                                    <span class="text-sm font-bold tabular-nums">{{ angka($s->total) }}</span>
                                </li>
                            @empty
                                <li class="text-sm text-ink-3">Belum ada pendukung.</li>
                            @endforelse
                        </ol>
                    </section>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.app>
