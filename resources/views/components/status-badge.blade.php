@props(['event'])
@php $s = $event->status(); @endphp
<span class="flex flex-wrap items-center gap-1.5">
    @if ($s === 'buka')
        <span class="badge badge-open badge-dot">Buka</span>
        <span class="badge badge-live badge-dot">LIVE</span>
    @elseif ($s === 'segera')
        <span class="badge badge-soon badge-dot">Segera</span>
    @else
        <span class="badge badge-done badge-dot">{{ $event->announced_at ? 'Diumumkan' : 'Selesai' }}</span>
    @endif
</span>
