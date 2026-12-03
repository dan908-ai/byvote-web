<x-layouts.app title="Admin · Moderasi pesan" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" title="Moderasi <em>pesan</em>">
        <x-slot:actions>
            <nav class="inline-flex gap-1 rounded-control border border-line bg-white p-1" aria-label="Saring pesan">
                @foreach (['semua' => 'Semua', 'tampil' => 'Tampil', 'tersembunyi' => 'Tersembunyi'] as $k => $label)
                    <a href="{{ route('admin.index', ['moderasi', 'filter' => $k]) }}" @class(['tab', 'bg-navy !text-white' => $filter === $k]) @if ($filter === $k) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </x-slot:actions>

        <section class="card p-4 sm:p-6">
            <div class="flex items-center justify-between gap-3 px-1">
                <h2 class="text-lg font-semibold">Pesan dukungan</h2>
                @if ($pending)<span class="badge badge-dot bg-yellow-50 text-navy">{{ $pending }} baru 24 jam</span>@endif
            </div>
            <ul class="mt-4 space-y-3">
                @forelse ($messages as $m)
                    @php $risky = preg_match('/(curang|http|www\.|promo|bio|anjing|bodoh)/i', $m->message); @endphp
                    <li @class(['flex items-center gap-4 rounded-card p-4 transition-colors', 'bg-cloud' => ! $m->is_hidden, 'bg-white ring-1 ring-line' => $m->is_hidden]) data-reveal style="--i:{{ $loop->index % 4 }}">
                        <x-avatar :user="$m->user" size="40" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs">
                                <span class="font-semibold">{{ $m->is_anonymous ? 'Pendukung rahasia' : $m->user?->name }}</span>
                                <span class="text-ink-3">untuk {{ $m->candidate->name }}, {{ $m->amount }} suara, {{ $m->created_at->diffForHumans() }}</span>
                                @if ($risky && ! $m->is_hidden)<span class="ml-1 font-semibold text-danger">· Perlu dicek</span>@endif
                            </p>
                            <p @class(['mt-1 text-[15px]', 'text-ink-3 line-through' => $m->is_hidden])>“{{ $m->message }}”</p>
                        </div>
                        <form method="POST" action="{{ route('admin.votes.toggle', $m) }}">@csrf @method('PATCH')
                            @if ($m->is_hidden)
                                <button class="btn btn-outline btn-sm"><x-icon name="eye-off" size="14" />Tampilkan</button>
                            @else
                                <button class="grid size-10 place-items-center rounded-control border border-line bg-white text-ink-2 transition hover:border-danger hover:text-danger" aria-label="Sembunyikan pesan dari {{ $m->user?->name }}" title="Sembunyikan"><x-icon name="x" size="16" /></button>
                            @endif
                        </form>
                    </li>
                @empty
                    <li class="rounded-card bg-cloud p-8 text-center text-sm text-ink-3">Tidak ada pesan di filter ini.</li>
                @endforelse
            </ul>
            <div class="mt-6">{{ $messages->links('partials.pagination') }}</div>
        </section>
    </x-admin-shell>
</x-layouts.app>
