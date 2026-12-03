<footer class="container-page pt-16 pb-28 lg:pb-12">
    <div class="rounded-card bg-navy px-6 py-10 text-white sm:px-10">
        <div class="grid gap-10 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <img src="{{ asset('img/byvote-logo-on-blue.svg') }}" alt="by.vote" width="120" height="60" loading="lazy" class="h-14 w-auto">
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/80">Konsep fitur voting berbasis pembelian produk by.U. Dibuat untuk tugas tim Inlife, bukan produk resmi Telkomsel.</p>
            </div>
            @foreach ([
                'Produk' => [['events.index', 'Event Voting'], ['shop', 'Dapatkan Suara'], ['wallet', 'Dompet Suara']],
                'Bantuan' => [['help', 'Cara vote'], ['help', 'Syarat & ketentuan', 'syarat'], ['help', 'Kebijakan privasi', 'privasi']],
                'Untuk Panitia' => [['panitia.index', 'Dashboard panitia'], ['admin.index', 'Admin']],
            ] as $heading => $items)
                <div>
                    <h2 class="text-sm font-semibold">{{ $heading }}</h2>
                    <ul class="mt-4 space-y-3 text-sm text-white/80">
                        @foreach ($items as $it)
                            <li><a class="hover:text-white" href="{{ route($it[0]).(isset($it[2]) ? '#'.$it[2] : '') }}">{{ $it[1] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <div class="mt-10 flex flex-col gap-2 border-t border-white/15 pt-6 text-xs text-white/70 sm:flex-row sm:justify-between">
            <p>© {{ date('Y') }} Inlife · Konsep Sistem Informasi</p>
            <p>Harga dan kuota adalah contoh untuk prototipe.</p>
        </div>
    </div>
</footer>
