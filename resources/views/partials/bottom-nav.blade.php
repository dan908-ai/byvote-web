@php
    $items = [
        ['home', 'Beranda', 'home', 'home'],
        ['events.index', 'Event', 'events.*', 'ticket'],
        ['shop', 'Toko', 'shop', 'store'],
    ];
    $items = array_merge($items, auth()->check()
        ? [['wallet', 'Dompet', 'wallet', 'wallet'], ['account', 'Akun', 'account', 'user']]
        : [['login', 'Masuk', 'login*', 'user']]);
@endphp
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Navigasi bawah">
    <ul @class(["grid", "grid-cols-5" => auth()->check(), "grid-cols-4" => ! auth()->check()])>
        @foreach ($items as [$route, $label, $pattern, $icon])
            @php $active = request()->routeIs($pattern); @endphp
            <li>
                <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                   @class(['flex min-h-16 flex-col items-center justify-center gap-1 text-[11px] font-semibold', 'text-blue-deep' => $active, 'text-ink-3' => ! $active])>
                    <x-icon :name="$icon" size="22" />{{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
