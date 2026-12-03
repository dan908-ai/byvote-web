<x-layouts.app title="Admin">
    <section class="container-page pt-12">
        <p class="eyebrow">Admin platform</p>
        <h1 class="h-section mt-3">Aturan, moderasi, dan <em>audit</em></h1>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <section class="card p-6">
                <h2 class="text-lg font-semibold">Konversi produk ke suara</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="text-left text-xs text-ink-3"><th class="py-2 font-medium">Produk</th><th class="py-2 font-medium">Jenis</th><th class="py-2 text-right font-medium">Harga</th><th class="py-2 text-right font-medium">Suara</th></tr></thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($products as $p)
                                <tr><td class="py-2.5 font-medium">{{ $p->name }}</td><td class="py-2.5 text-ink-2">{{ $p->typeLabel() }}</td><td class="py-2.5 text-right tabular-nums">{{ $p->formattedPrice() }}</td><td class="py-2.5 text-right"><span class="vote-chip">+{{ $p->vote_reward }}</span></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-semibold">Moderasi pesan</h2>
                <ul class="mt-3 divide-y divide-line">
                    @foreach ($messages as $m)
                        <li class="flex items-start justify-between gap-3 py-3 text-sm">
                            <div class="min-w-0"><p @class(['text-ink-3 line-through' => $m->is_hidden])>“{{ $m->message }}”</p><p class="text-xs text-ink-3">{{ $m->user?->name }} → {{ $m->candidate->name }}</p></div>
                            <form method="POST" action="{{ route('admin.votes.toggle', $m) }}">@csrf @method('PATCH')
                                <button class="btn btn-outline btn-sm">{{ $m->is_hidden ? 'Tampilkan' : 'Sembunyikan' }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-semibold">Akun ditandai</h2>
                <ul class="mt-3 divide-y divide-line">
                    @forelse ($flagged as $u)
                        <li class="flex items-center justify-between gap-3 py-3 text-sm">
                            <span>{{ $u->name }} @if($u->is_blocked)<span class="badge badge-done ml-2">Dibekukan</span>@endif</span>
                            <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf @method('PATCH')
                                <button class="btn btn-outline btn-sm">{{ $u->is_blocked ? 'Pulihkan' : 'Bekukan' }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-4 text-sm text-ink-3">Tidak ada pola mencurigakan saat ini.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6">
                <h2 class="text-lg font-semibold">Audit log</h2>
                <ul class="mt-3 space-y-2 font-mono text-xs">
                    @foreach ($logs as $l)
                        <li class="flex justify-between gap-3"><span class="truncate"><span class="text-blue-deep">{{ $l->action }}</span> {{ $l->user?->name }}</span><span class="shrink-0 text-ink-3">{{ $l->created_at->format('d/m H:i') }}</span></li>
                    @endforeach
                </ul>
            </section>
        </div>
    </section>
</x-layouts.app>
