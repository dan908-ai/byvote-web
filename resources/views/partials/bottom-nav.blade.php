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
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Navigasi bawah">
    <ul @class(["grid", "grid-cols-5" => auth()->check(), "grid-cols-4" => ! auth()->check()])>
        @foreach ($items as [$route, $label, $pattern, $icon])
            @php $active = request()->routeIs($pattern); @endphp
            <li>
                <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                   @class(['flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-semibold', 'text-blue-deep' => $active, 'text-ink-3' => ! $active])>
                    <span @class(['grid size-9 place-items-center rounded-control transition', 'bg-blue-50 scale-110' => $active, 'opacity-80 grayscale-[35%]' => ! $active])><img src="{{ asset('img/'.$icon) }}" alt="" width="28" height="28" @class(['size-7 object-contain', 'rounded-[6px]' => str_starts_with($icon, 'mascot')])></span>{{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
