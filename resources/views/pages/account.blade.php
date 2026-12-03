<x-layouts.app title="Akun Saya">
    <section class="container-page pt-12">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-4">
                <x-avatar :user="$user" :size="64" class="text-lg" />
                <div>
                    <h1 class="text-3xl font-semibold tracking-tight">{{ $user->name }}</h1>
                    <p class="text-sm text-ink-3">{{ $user->maskedMsisdn() }} · {{ angka($balance) }} suara</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($user->isPanitia())<a href="{{ route('panitia.index') }}" class="btn btn-outline">Dashboard panitia</a>@endif
                @if ($user->isAdmin())<a href="{{ route('admin.index') }}" class="btn btn-outline">Admin</a>@endif
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost"><x-icon name="logout" size="16" />Keluar</button></form>
            </div>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
            <form method="POST" action="{{ route('account.update') }}" class="card h-fit p-6">
                @csrf @method('PUT')
                <h2 class="text-lg font-semibold">Profil & privasi</h2>
                <label for="name" class="label mt-5">Nama tampilan</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" maxlength="60" required autocomplete="nickname">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
                <label class="mt-4 flex min-h-11 cursor-pointer items-start gap-3 text-sm">
                    <input type="checkbox" name="hide_name" value="1" class="mt-0.5 size-5 accent-blue" @checked(old('hide_name', $user->hide_name))>
                    <span>Sembunyikan nama saya di feed dan Top Pendukung<span class="block text-ink-3">Kamu akan tampil sebagai “Pendukung rahasia”.</span></span>
                </label>
                <button class="btn btn-dark mt-5 w-full">Simpan</button>
            </form>

            <div class="space-y-6">
                <section class="card p-6">
                    <h2 class="text-lg font-semibold">Riwayat transaksi</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="text-left text-xs text-ink-3"><th class="py-2 font-medium">Tanggal</th><th class="py-2 font-medium">Produk</th><th class="py-2 font-medium">Suara</th><th class="py-2 text-right font-medium">Total</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                @forelse ($orders as $o)
                                    <tr><td class="py-3 whitespace-nowrap text-ink-2">{{ $o->created_at->translatedFormat('j M Y') }}</td><td class="py-3"><a class="font-medium hover:text-blue-deep" href="{{ route('orders.show', $o) }}">{{ $o->product->name }}</a></td><td class="py-3 text-success">+{{ $o->vote_reward }}</td><td class="py-3 text-right tabular-nums">{{ rupiah($o->total) }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="py-6 text-center text-ink-3">Belum ada transaksi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="card p-6">
                    <h2 class="text-lg font-semibold">Riwayat vote</h2>
                    <ul class="mt-3 divide-y divide-line">
                        @forelse ($votes as $v)
                            <li class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0"><a href="{{ route('events.candidate', [$v->candidate->category->event, $v->candidate]) }}" class="font-medium hover:text-blue-deep">{{ $v->candidate->name }}</a><p class="truncate text-xs text-ink-3">{{ $v->candidate->category->event->name }} · {{ $v->created_at->diffForHumans() }}</p></div>
                                <span class="font-semibold tabular-nums">−{{ $v->amount }}</span>
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-ink-3">Belum ada vote.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </section>
</x-layouts.app>
