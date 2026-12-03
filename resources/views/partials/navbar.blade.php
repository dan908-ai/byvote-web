@php
    $links = [
        ['home', 'Beranda', 'home'],
        ['events.index', 'Event', 'events.*'],
        ['shop', 'Dapatkan Suara', 'shop'],
        ['help', 'Bantuan', 'help'],
    ];
@endphp
<header @class(['relative z-30 pt-4', 'absolute inset-x-0 top-0' => $overlay])>
    <div class="container-page">
        <nav class="flex h-16 items-center justify-between gap-4 rounded-card border border-white/60 bg-white/95 pr-2 pl-4 shadow-[0_8px_24px_-12px_rgb(10_17_40/0.25)] backdrop-blur" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="by.vote, ke beranda">
                <img src="{{ asset('img/byvote-logo-on-light.svg') }}" alt="by.vote" width="88" height="44" class="h-10 w-auto">
            </a>
            <ul class="hidden items-center gap-1 rounded-control bg-cloud p-1 lg:flex">
                @foreach ($links as [$route, $label, $pattern])
                    <li>
                        <a href="{{ route($route) }}" @class(['tab', 'bg-navy !text-white shadow-none' => request()->routeIs($pattern)])
                           @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('wallet') }}" class="vote-chip min-h-9 px-3 text-[13px]" aria-label="Saldo {{ $navBalance }} suara, buka Dompet Suara">
                        <x-icon name="ballot" size="15" /><span data-balance>{{ angka($navBalance) }}</span> suara
                    </a>
                    <a href="{{ route('account') }}" class="hidden sm:block" aria-label="Akun saya">
                        <x-avatar :user="auth()->user()" :size="40" />
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost hidden sm:inline-flex">Masuk</a>
                    <a href="{{ route('login') }}" class="btn btn-dark">Daftar <x-icon name="arrow-up-right" size="16" /></a>
                @endauth
            </div>
        </nav>
    </div>
</header>
