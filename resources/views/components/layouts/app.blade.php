@props(['title' => null, 'description' => null, 'overlayNav' => false, 'bodyClass' => 'bg-cloud', 'preload' => null, 'bare' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · by.vote' : 'by.vote · Beli Kuota, Dapat Suara, Dukung Jagoanmu' }}</title>
    <meta name="description" content="{{ $description ?? 'by.vote mengubah setiap pembelian kartu perdana, paket, atau ballot menjadi minimal 2 suara untuk mendukung tim, duta, dan kandidat favoritmu secara live.' }}">
    <meta name="theme-color" content="#0a9ee0">
    <link rel="icon" href="{{ asset('img/byvote-icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="by.vote">
    <meta property="og:title" content="{{ $title ?? 'by.vote' }}">
    <meta property="og:description" content="{{ $description ?? 'Beli kuota, dapat suara, dukung jagoanmu.' }}">
    <meta property="og:image" content="{{ asset('img/og.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    <script type="speculationrules" nonce="{{ Vite::cspNonce() }}">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/keluar","/masuk/*","/checkout/*"]}}]},"eagerness":"moderate"}]}</script>
    {{ $preload }}
    @foreach (['node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2', 'node_modules/@fontsource/instrument-serif/files/instrument-serif-latin-400-italic.woff2'] as $font)
        <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset($font) }}" crossorigin>
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh {{ $bodyClass ?? 'bg-cloud' }}">
<a href="#konten" class="skip-link">Langsung ke konten</a>

@unless ($bare)
    @include('partials.navbar', ['overlay' => $overlayNav ?? false])
@endunless

<main id="konten" @class(['pb-28 lg:pb-0' => ! $bare])>
    {{ $slot }}
</main>

@unless ($bare)
    @include('partials.footer')
    @include('partials.bottom-nav')
@endunless
@auth @include('partials.vote-dialog') @endauth

@auth
    <dialog id="logout-dialog" class="modal" aria-labelledby="logout-title">
        <div class="rounded-card bg-white p-6 text-center">
            <img src="{{ asset('img/mascot/sad.svg').'?v=2' }}" alt="" width="88" height="88" class="mx-auto size-[88px] rounded-control">
            <h2 id="logout-title" class="mt-4 text-xl font-semibold">Yakin ingin keluar?</h2>
            <p class="mt-1 text-sm text-ink-2">Suaramu tetap aman di akun. Kamu bisa masuk lagi kapan saja.</p>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button" class="btn btn-outline" data-logout-no>Batal</button>
                <button type="button" class="btn btn-dark" data-logout-yes>Ya, keluar</button>
            </div>
        </div>
    </dialog>
    <dialog id="confirm-dialog" class="modal" aria-labelledby="confirm-title">
        <div class="rounded-card bg-white p-6 text-center">
            <img src="{{ asset('img/mascot/wow.svg').'?v=2' }}" alt="" width="88" height="88" class="mx-auto size-[88px] rounded-control">
            <h2 id="confirm-title" class="mt-4 text-xl font-semibold">Yakin ingin menghapus?</h2>
            <p class="mt-1 text-sm text-ink-2" data-confirm-text></p>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button" class="btn btn-outline" data-confirm-no>Batal</button>
                <button type="button" class="btn btn-dark" data-confirm-yes>Ya, hapus</button>
            </div>
        </div>
    </dialog>
@endauth
<div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex justify-center px-4" aria-live="polite" role="status">
    @if (session('toast'))
        <div class="toast pointer-events-auto flex max-w-md items-start gap-3 rounded-card bg-navy px-4 py-3 text-sm text-white shadow-xl">
            <x-icon name="check" size="18" class="mt-0.5 text-yellow" /><span>{{ session('toast') }}</span>
        </div>
    @endif
</div>
</body>
</html>
