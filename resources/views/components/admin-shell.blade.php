@props(['section' => null, 'title', 'eyebrow' => 'Admin', 'pending' => 0, 'flaggedCount' => 0, 'nav' => null, 'role' => 'admin'])
@php
    // Menu: admin memakai daftar bagian AdminController, panitia mengirim menu sendiri.
    $nav ??= collect(\App\Http\Controllers\Admin\AdminController::SECTIONS)->map(fn ($v, $key) => [
        route('admin.index', $key), $v[0], $v[1], $key === $section, ['moderasi' => $pending, 'akun' => $flaggedCount][$key] ?? 0,
    ])->values()->all();
    [$moods, $roleName, $menuLabel] = $role === 'panitia' ? [['happy', 'calm', 'wow'], 'Panitia event', 'PANITIA'] : [['cool', 'star', 'wink'], 'Super admin', 'ADMIN'];
    // Maskot profil tanpa tulisan, variasinya mengikuti akun.
    $mascot = $moods[(auth()->id() ?? 0) % count($moods)];
@endphp
{{-- Tata letak khusus staf (admin/panitia, Figma D17): sidebar navy tetap di kiri, konten di kanan. --}}
<div class="min-h-dvh lg:grid lg:grid-cols-[272px_1fr]">
    <aside class="sticky top-0 z-30 flex flex-col bg-navy text-white lg:h-dvh">
        <div class="flex items-center justify-between gap-3 px-4 py-3 lg:block lg:px-6 lg:pt-8 lg:pb-0">
            <span class="block w-fit">
                <img src="{{ asset('img/byvote-logo-on-blue.svg') }}" alt="by.vote" width="150" height="76" class="h-10 w-auto lg:h-[76px]">
            </span>
            <span class="text-xs font-semibold tracking-[0.12em] text-white/60 lg:hidden">{{ $menuLabel }}</span>
        </div>
        <p class="mt-10 hidden px-6 text-xs font-semibold tracking-[0.12em] text-white/60 lg:block">{{ $menuLabel }}</p>
        <nav class="overflow-x-auto px-3 pb-3 [scrollbar-width:none] lg:mt-3 lg:flex-1 lg:overflow-visible lg:px-6 lg:pb-0" aria-label="Menu admin">
            <ul class="flex gap-1 lg:flex-col">
                @foreach ($nav as [$href, $label, $icon, $active, $badge])
                    <li>
                        <a href="{{ $href }}" @if ($active) aria-current="page" @endif
                           @class(['group flex min-h-11 items-center gap-3 rounded-control px-3.5 text-sm font-medium whitespace-nowrap transition-colors', 'bg-navy-700 text-white' => $active, 'text-white/75 hover:bg-white/5 hover:text-white' => ! $active])>
                            <x-icon :name="$icon" size="18" :class="'transition-transform group-hover:scale-110 '.($active ? 'text-yellow' : '')" />
                            <span class="flex-1 truncate">{{ $label }}</span>
                            @if ($badge)<span class="rounded-[4px] bg-pink-deep px-1.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">{{ $badge }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="m-6 hidden items-center gap-3 rounded-card bg-navy-700 p-3.5 lg:flex">
            <img src="{{ asset("img/mascot/$mascot.svg").'?v=2' }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-control">
            <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">{{ auth()->user()->name }}</span><span class="text-xs text-white/70">{{ $roleName }}</span></span>
            <form method="POST" action="{{ route('logout') }}" data-logout>@csrf
                <button class="grid size-9 place-items-center rounded-control text-white/70 hover:bg-white/10 hover:text-white" aria-label="Keluar"><x-icon name="logout" size="16" /></button>
            </form>
        </div>
    </aside>

    <main id="konten" class="min-w-0 px-4 py-8 sm:px-8 lg:px-14 lg:py-12">
        <div class="mx-auto max-w-[1100px]">
            <div class="enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm text-ink-3">{{ $eyebrow }}</p>
                    <h1 class="mt-2 text-[2rem] leading-tight font-semibold tracking-[-0.02em] sm:text-[2.75rem]" data-words>{!! $title !!}</h1>
                </div>
                @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
            </div>
            <div class="mt-8">{{ $slot }}</div>
        </div>
    </main>
</div>
