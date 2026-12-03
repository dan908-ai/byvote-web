<x-layouts.app :title="$title">
    <section class="container-page max-w-xl pt-16 text-center">
        <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" class="mx-auto w-36">
        <p class="mt-4 text-sm font-semibold text-blue-deep">{{ $code }}</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
        <p class="mt-3 text-ink-2">{{ $message }}</p>
        <a href="{{ route('home') }}" class="btn btn-dark mt-8">Kembali ke beranda</a>
    </section>
</x-layouts.app>
