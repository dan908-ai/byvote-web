<x-layouts.app title="Admin · Kelola event" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" title="Kelola <em>event</em>">
        <x-slot:actions>
            <a href="{{ route('admin.events.create') }}" class="btn btn-dark btn-lg"><x-icon name="plus" size="16" />Buat event</a>
        </x-slot:actions>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($events as $e)
                <article class="card lift flex flex-col p-6" data-reveal style="--i:{{ $loop->index % 2 }}">
                    <div class="flex items-start justify-between gap-3">
                        <x-status-badge :event="$e" />
                        <span @class(['badge', 'bg-success-50 text-success' => $e->is_published, 'bg-cloud text-ink-2' => ! $e->is_published])>{{ $e->is_published ? 'Tayang' : 'Disembunyikan' }}</span>
                    </div>
                    <h2 class="mt-4 text-xl font-semibold">{{ $e->name }}</h2>
                    <p class="mt-1 text-sm text-ink-2">{{ $e->organizer }}, {{ $e->location }}</p>
                    <dl class="mt-5 grid grid-cols-3 gap-3 rounded-control bg-cloud p-3 text-sm">
                        <div><dt class="text-xs text-ink-3">Periode</dt><dd class="mt-0.5 font-medium">{{ $e->periodLabel() }}</dd></div>
                        <div><dt class="text-xs text-ink-3">Kandidat</dt><dd class="mt-0.5 font-medium tabular-nums">{{ $e->candidates_count }}</dd></div>
                        <div><dt class="text-xs text-ink-3">Panitia</dt><dd class="mt-0.5 truncate font-medium">{{ $e->owner?->name ?? '-' }}</dd></div>
                    </dl>
                    <div class="mt-6 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.events.toggle', $e) }}">@csrf @method('PATCH')
                            <button @class(['btn btn-sm', 'btn-dark' => $e->is_published, 'btn-primary' => ! $e->is_published])>{{ $e->is_published ? 'Sembunyikan' : 'Tayangkan' }}</button>
                        </form>
                        <a href="{{ route('admin.events.edit', $e) }}" class="btn btn-sm btn-outline"><x-icon name="pencil" size="14" />Ubah</a>
                        <form method="POST" action="{{ route('admin.events.destroy', $e) }}" class="ml-auto" data-confirm="Hapus event “{{ $e->name }}”? Semua kandidat dan suaranya ikut terhapus.">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-ghost text-pink-deep hover:bg-pink-50"><x-icon name="trash" size="14" />Hapus</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </x-admin-shell>
</x-layouts.app>
