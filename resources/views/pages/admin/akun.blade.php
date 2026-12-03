<x-layouts.app title="Admin · Akun ditandai" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" title="Akun <em>ditandai</em>">
        <div class="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
            <section class="card p-6" data-reveal>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Pola tidak wajar & akun beku</h2>
                    <span class="badge badge-dot bg-pink-50 text-pink-deep">{{ $flagged->count() }} akun</span>
                </div>
                <p class="mt-1 text-sm text-ink-2">Ditandai otomatis bila lebih dari 3 vote dalam 1 menit.</p>
                <ul class="mt-5 divide-y divide-line">
                    @forelse ($flagged as $u)
                        @include('pages.admin.partials.user-row', ['u' => $u])
                    @empty
                        <li class="flex items-center gap-3 rounded-card bg-success-50 p-4 text-sm text-success"><x-icon name="shield" size="18" />Tidak ada pola mencurigakan saat ini.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6" data-reveal="right">
                <h2 class="text-lg font-semibold">Cari pengguna</h2>
                <form method="GET" action="{{ route('admin.index', 'akun') }}" class="mt-4 flex gap-2" role="search">
                    <label for="q" class="sr-only">Nama atau nomor</label>
                    <input id="q" name="q" value="{{ $term }}" class="input flex-1" placeholder="Nama atau nomor by.U" autocomplete="off">
                    <button class="btn btn-dark" aria-label="Cari"><x-icon name="search" size="16" /></button>
                </form>
                <ul class="mt-4 divide-y divide-line">
                    @if ($term !== '')
                        @forelse ($users as $u)
                            @include('pages.admin.partials.user-row', ['u' => $u])
                        @empty
                            <li class="py-4 text-sm text-ink-3">Tidak ada yang cocok dengan “{{ $term }}”.</li>
                        @endforelse
                    @endif
                </ul>
            </section>
        </div>
    </x-admin-shell>
</x-layouts.app>
