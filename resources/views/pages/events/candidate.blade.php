@php $open = $event->isOpen(); $pct = round($candidate->votes_count / $categoryTotal * 100); @endphp
<x-layouts.app :title="$candidate->name.' · '.$event->name" :description="'Dukung '.$candidate->name.' ('.$candidate->origin.') di '.$event->name.'.'">
    <section class="container-page pt-8">
        <a href="{{ route('events.show', ['event' => $event, 'kategori' => $candidate->category_id]) }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-ink-2 hover:text-navy">
            <x-icon name="chevron-left" size="16" />{{ $event->name }} · {{ $candidate->category->name }}
        </a>

        <div class="mt-4 grid gap-6 lg:grid-cols-[400px_1fr]">
            <div class="card overflow-hidden">
                <div class="aspect-[4/5] bg-cloud"><x-candidate-photo :candidate="$candidate" :eager="true" /></div>
            </div>
            <div>
                <div class="card p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge bg-navy text-white">No. {{ str_pad($candidate->number, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="badge bg-yellow-50 text-[#8a6d00]"><x-icon name="trophy" size="13" />Peringkat {{ $rank }}</span>
                        <x-status-badge :event="$event" />
                    </div>
                    <h1 class="mt-4 text-4xl font-semibold tracking-[-0.03em]">{{ $candidate->name }}</h1>
                    <p class="mt-1 text-ink-2">{{ $candidate->origin }} · {{ $candidate->category->name }}</p>
                    <p class="mt-5 leading-relaxed text-ink-2">{{ $candidate->bio }}</p>

                    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div class="rounded-card bg-cloud p-4"><p class="text-xs text-ink-3">Total suara</p><p class="mt-1 text-2xl font-bold tabular-nums">{{ angka($candidate->votes_count) }}</p></div>
                        <div class="rounded-card bg-cloud p-4"><p class="text-xs text-ink-3">Porsi kategori</p><p class="mt-1 text-2xl font-bold tabular-nums">{{ $pct }}%</p></div>
                        <div class="col-span-2 rounded-card bg-cloud p-4 sm:col-span-1"><p class="text-xs text-ink-3">Peringkat</p><p class="mt-1 text-2xl font-bold">#{{ $rank }}</p></div>
                    </div>

                    <div class="sticky bottom-20 z-10 mt-6 flex gap-3 lg:static">
                        @if ($open)
                            @auth
                                <button type="button" class="btn btn-blue btn-lg flex-1" data-vote-open data-id="{{ $candidate->id }}" data-name="{{ $candidate->name }}" data-action="{{ route('vote.store', $candidate) }}">Vote {{ $candidate->name }}</button>
                            @else
                                <a href="{{ route('login', ['ke' => request()->getRequestUri()]) }}" class="btn btn-blue btn-lg flex-1">Masuk untuk vote</a>
                            @endauth
                        @else
                            <span class="btn btn-outline btn-lg flex-1 cursor-default text-ink-3">{{ $event->status() === 'segera' ? 'Voting belum dibuka' : 'Voting sudah ditutup' }}</span>
                        @endif
                        <button type="button" class="btn btn-outline btn-lg btn-icon bg-white" data-share data-title="Dukung {{ $candidate->name }} di by.vote" aria-label="Bagikan"><x-icon name="share" /></button>
                    </div>
                </div>

                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    <section class="card p-5">
                        <h2 class="text-lg font-semibold">Pendukung teratas</h2>
                        <ol class="mt-3 space-y-2">
                            @forelse ($supporters as $i => $s)
                                <li class="flex items-center gap-3 text-sm">
                                    <span class="w-4 text-ink-3">{{ $i + 1 }}</span><x-avatar :user="$s->user" :size="32" />
                                    <span class="flex-1 truncate font-medium">{{ $s->user->publicName() }}</span><span class="font-bold tabular-nums">{{ angka($s->total) }}</span>
                                </li>
                            @empty
                                <li class="text-sm text-ink-3">Belum ada pendukung.</li>
                            @endforelse
                        </ol>
                    </section>
                    <section class="card p-5">
                        <h2 class="text-lg font-semibold">Pesan dukungan</h2>
                        <ul class="mt-3 space-y-3">
                            @forelse ($messages as $m)
                                <li class="rounded-card bg-cloud p-3 text-sm"><p class="text-ink-2">“{{ $m->message }}”</p><p class="mt-1 text-xs text-ink-3">{{ $m->supporterName() }} · {{ $m->created_at->diffForHumans() }}</p></li>
                            @empty
                                <li class="text-sm text-ink-3">Belum ada pesan.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
