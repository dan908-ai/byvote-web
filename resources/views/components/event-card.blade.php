@props(['event'])
@php $status = $event->status(); @endphp
<article class="card flex flex-col overflow-hidden">
    <div class="relative">
        <x-event-banner :event="$event" />
        <div class="absolute top-3 left-3"><x-status-badge :event="$event" /></div>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-lg leading-snug font-semibold">
            <a href="{{ route('events.show', $event) }}" class="hover:text-blue-deep">{{ $event->name }}</a>
        </h3>
        <p class="mt-1 text-sm text-ink-3">oleh {{ $event->organizer }}</p>
        <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-[13px] text-ink-2">
            <li class="flex items-center gap-1.5"><x-icon name="calendar" size="15" />{{ $event->periodLabel() }}</li>
            <li class="flex items-center gap-1.5"><x-icon name="pin" size="15" />{{ $event->location }}</li>
            <li class="flex items-center gap-1.5"><x-icon name="users" size="15" />{{ $event->categories_count }} kategori · {{ $event->candidates_count }} kandidat</li>
        </ul>
        <div class="mt-5 flex items-end justify-between gap-3">
            @if ($status === 'segera')
                <div>
                    <p class="text-xl font-bold">Mulai {{ $event->start_at->translatedFormat('j M') }}</p>
                    <p class="text-xs text-ink-3">voting belum dibuka</p>
                </div>
            @else
                <div>
                    <p class="text-xl font-bold tabular-nums">{{ angka($event->votes_total ?? 0) }}</p>
                    <p class="text-xs text-ink-3">total suara</p>
                </div>
                @if ($status === 'buka')
                    <span class="badge bg-pink-50 text-pink-deep"><x-icon name="clock" size="13" />Tutup dalam {{ $event->end_at->diffForHumans(['parts' => 2, 'short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</span>
                @endif
            @endif
        </div>
        <div class="mt-5 pt-0">
            @if ($status === 'segera')
                <a href="{{ route('events.show', ['event' => $event, 'tab' => 'info']) }}" class="btn btn-outline w-full">Lihat detail <x-icon name="arrow-up-right" size="16" /></a>
            @elseif ($status === 'buka')
                <a href="{{ route('events.show', $event) }}" class="btn btn-dark w-full">Masuk Arena <x-icon name="arrow-up-right" size="16" /></a>
            @else
                <a href="{{ route('events.show', ['event' => $event, 'tab' => 'klasemen']) }}" class="btn btn-outline w-full">Lihat hasil <x-icon name="arrow-up-right" size="16" /></a>
            @endif
        </div>
    </div>
</article>
