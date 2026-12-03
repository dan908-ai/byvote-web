@props(['candidate', 'event', 'rank', 'total', 'myVotes' => 0, 'eager' => false])
@php
    $pct = round($candidate->votes_count / max(1, $total) * 100);
    $open = $event->isOpen();
@endphp
<article @class(['card lift group flex h-full flex-col overflow-hidden', 'ring-2 ring-yellow' => $rank === 1 && $candidate->votes_count > 0]) data-candidate="{{ $candidate->id }}">
    <a href="{{ route('events.candidate', [$event, $candidate]) }}" class="relative block aspect-[4/5] overflow-hidden bg-cloud">
        <x-candidate-photo :candidate="$candidate" :eager="$eager" class="size-full object-cover transition-transform duration-700 group-hover:scale-105" />
        <span @class(['badge absolute top-3 left-3', 'bg-yellow text-navy' => $rank === 1, 'bg-navy text-white' => $rank !== 1])>
            @if ($rank === 1)<x-icon name="trophy" size="13" />@endif #{{ $rank }}
        </span>
        <span class="badge absolute top-3 right-3 bg-white text-navy">No. {{ str_pad($candidate->number, 2, '0', STR_PAD_LEFT) }}</span>
        @if ($myVotes > 0)
            <span class="badge absolute bottom-3 left-3 bg-success text-white"><x-icon name="check" size="13" />Kamu memberi {{ angka($myVotes) }} suara</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        <h3 class="font-semibold"><a href="{{ route('events.candidate', [$event, $candidate]) }}" class="hover:text-blue-deep">{{ $candidate->name }}</a></h3>
        <p class="text-[13px] text-ink-3">{{ $candidate->origin }}</p>
        <div class="mt-3 flex items-baseline justify-between text-[13px]">
            <span class="font-semibold tabular-nums" data-votes>{{ angka($candidate->votes_count) }} suara</span>
            <span class="text-ink-3 tabular-nums" data-pct>{{ $pct }}%</span>
        </div>
        <div class="progress mt-1.5" role="presentation"><span data-bar style="width: {{ $pct }}%" @class(['!bg-yellow' => $rank === 1])></span></div>
        <div class="mt-4 flex gap-2">
            @if ($open)
                @auth
                    <button type="button" class="btn {{ $myVotes > 0 ? 'btn-outline' : 'btn-blue' }} flex-1"
                            data-vote-open data-id="{{ $candidate->id }}" data-name="{{ $candidate->name }}"
                            data-action="{{ route('vote.store', $candidate) }}">{{ $myVotes > 0 ? 'Vote lagi' : 'Vote' }}</button>
                @else
                    <a href="{{ route('login', ['ke' => request()->getRequestUri()]) }}" class="btn btn-blue flex-1">Vote</a>
                @endauth
            @else
                <span class="btn btn-outline flex-1 cursor-default text-ink-3">{{ $event->status() === 'segera' ? 'Belum dibuka' : 'Ditutup' }}</span>
            @endif
            <button type="button" class="btn btn-outline btn-icon" data-share data-title="Dukung {{ $candidate->name }} di by.vote"
                    data-url="{{ route('events.candidate', [$event, $candidate]) }}" aria-label="Bagikan {{ $candidate->name }}">
                <x-icon name="share" size="16" />
            </button>
        </div>
    </div>
</article>
