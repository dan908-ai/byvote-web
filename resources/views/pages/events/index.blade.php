<x-layouts.app title="Event Voting" description="Daftar event voting by.vote: pemilihan duta, lomba paskibra, festival band, dan ajang lain yang bisa kamu dukung.">
    <section class="container-page pt-12 sm:pt-16">
        <p class="eyebrow">Event voting</p>
        <h1 class="h-section mt-3">Pilih <em>arena</em> favoritmu</h1>
        <p class="lead mt-3 max-w-2xl">Semua event yang memakai suara dari pembelian by.U. Masuk arena untuk melihat kandidat dan klasemen live.</p>

        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="tabs self-start overflow-x-auto" aria-label="Filter status">
                @foreach (['semua' => 'Semua', 'buka' => 'Buka', 'segera' => 'Segera', 'selesai' => 'Selesai'] as $key => $label)
                    <a href="{{ route('events.index', array_filter(['status' => $key === 'semua' ? null : $key, 'q' => $q ?: null])) }}"
                       class="tab" @if($status === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('events.index') }}" role="search" class="relative sm:w-80">
                @if ($status !== 'semua')<input type="hidden" name="status" value="{{ $status }}">@endif
                <label for="q" class="sr-only">Cari event</label>
                <x-icon name="search" size="18" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-3" />
                <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Cari event, penyelenggara, kota" class="input pl-11" maxlength="60">
            </form>
        </div>

        @if ($events->isEmpty())
            <div class="card mt-10 p-10 text-center">
                <p class="text-lg font-semibold">Belum ada event yang cocok.</p>
                <p class="mt-2 text-sm text-ink-2">Coba kata kunci lain atau lihat semua event.</p>
                <a href="{{ route('events.index') }}" class="btn btn-dark mt-6">Lihat semua event</a>
            </div>
        @else
            <h2 class="sr-only">Daftar event</h2>
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($events as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
            <div class="mt-10">{{ $events->links() }}</div>
        @endif
    </section>
</x-layouts.app>
