<x-layouts.app title="Admin · Audit log" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" title="Audit <em>log</em>">
        <div class="flex flex-wrap gap-2" role="list" aria-label="Saring jenis aksi">
            <a href="{{ route('admin.index', 'audit') }}" @class(['chip-filter', 'is-on' => ! $action])>Semua</a>
            @foreach ($actions as $a)
                <a href="{{ route('admin.index', ['audit', 'aksi' => $a]) }}" @class(['chip-filter', 'is-on' => $action === $a])>{{ \App\Support\AuditText::LABELS[$a] ?? $a }}</a>
            @endforeach
        </div>

        <section class="card mt-6 overflow-hidden" data-reveal>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead><tr class="border-b border-line bg-cloud text-left text-xs text-ink-3">
                        <th class="px-5 py-3.5 font-medium">Waktu</th><th class="px-5 py-3.5 font-medium">Aksi</th><th class="px-5 py-3.5 font-medium">Keterangan</th><th class="px-5 py-3.5 font-medium">Oleh</th>
                    </tr></thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($logs as $l)
                            <tr class="transition-colors hover:bg-cloud/60">
                                <td class="px-5 py-3.5 whitespace-nowrap text-ink-2 tabular-nums">{{ $l->created_at->format('d M, H.i') }}</td>
                                <td class="px-5 py-3.5"><span class="rounded-[4px] px-2 py-1 font-mono text-[11px] {{ \App\Support\AuditText::tone($l->action) }}">{{ $l->action }}</span></td>
                                <td class="px-5 py-3.5">{{ \App\Support\AuditText::describe($l) }}</td>
                                <td class="px-5 py-3.5 text-ink-2">{{ $l->user?->name ?? 'sistem' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-ink-3">Belum ada catatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line p-4">{{ $logs->links('partials.pagination') }}</div>
        </section>
    </x-admin-shell>
</x-layouts.app>
