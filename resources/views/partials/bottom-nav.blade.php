@php
    $items = [
        ['home', 'Beranda', 'home', 'illus/house.svg'],
        ['events.index', 'Event', 'events.*', 'illus/ticket.webp'],
        ['shop', 'Toko', 'shop', 'illus/sim-card.webp'],
    ];
    $items = array_merge($items, auth()->check()
        ? [['wallet', 'Dompet', 'wallet', 'illus/ballot-box.webp'], ['account', 'Akun', 'account', 'mascot/happy.svg?v=2']]
        : [['login', 'Masuk', 'login*', 'mascot/wink.svg?v=2']]);
@endphp
<nav class="bottom-nav fixed inset-x-0 bottom-0 z-40 px-4 pb-[calc(env(safe-area-inset-bottom)+12px)] lg:hidden" aria-label="Navigasi bawah">
    <ul class="mx-auto flex max-w-md items-center justify-between gap-1 rounded-full bg-navy p-2 shadow-[0_12px_32px_-8px_rgb(10_17_40/0.55)]">
        @foreach ($items as [$route, $label, $pattern, $icon])
            @php $active = request()->routeIs($pattern); @endphp
            <li @class(['flex', 'flex-1' => ! $active])>
                <a href="{{ route($route) }}" @if($active) aria-current="page" @else aria-label="{{ $label }}" @endif
                   @class(['flex h-12 items-center justify-center rounded-full transition-all duration-300', 'gap-2 bg-yellow pr-4 pl-2 text-sm font-bold text-navy' => $active, 'w-full hover:bg-white/10' => ! $active])>
                    <img src="{{ asset('img/'.$icon) }}" alt="" width="30" height="30" @class(['size-[30px] object-contain', 'rounded-[6px]' => str_starts_with($icon, 'mascot')])>
                    @if ($active)<span>{{ $label }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>
