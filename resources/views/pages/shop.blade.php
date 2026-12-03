<x-layouts.app title="Dapatkan Suara" description="Beli kartu perdana, paket by.U, atau ballot. Setiap pembelian memberi minimal 2 suara.">
    <section class="container-page pt-12 sm:pt-16">
        <x-section-heading eyebrow="Dapatkan suara" :center="true">
            Beli yang kamu <em>butuh</em>, dapat <em>suara</em>
            <x-slot:lead>Setiap pembelian = minimal 2 suara. Harga dan kuota adalah contoh untuk prototipe, pembayaran disimulasikan.</x-slot:lead>
        </x-section-heading>

        <div class="mt-8 flex justify-center">
            <nav class="tabs" aria-label="Jenis produk">
                @foreach (\App\Models\Product::TYPES as $key => $label)
                    <a href="{{ route('shop', ['tab' => $key]) }}" class="tab" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div @class(['mt-10 grid items-stretch gap-5', 'md:grid-cols-2 lg:grid-cols-4' => $products->count() >= 4, 'md:grid-cols-3' => $products->count() === 3, 'mx-auto max-w-3xl md:grid-cols-2' => $products->count() <= 2])>
            @foreach ($products as $p)
                <x-product-card :product="$p" :highlight="$p->is_featured" />
            @endforeach
        </div>

        <div class="mt-10 grid gap-4 rounded-card border border-line bg-white p-6 sm:grid-cols-3">
            @foreach ([
                ['shield', 'Minimal 2 suara', 'Tidak ada pembelian yang menghasilkan 0 suara.'],
                ['clock', 'Berlaku 90 hari', 'Suara terlama dipakai lebih dulu secara otomatis.'],
                ['lock', 'Aman & tercatat', 'Setiap transaksi dan vote masuk audit log.'],
            ] as [$icon, $t, $d])
                <div class="flex gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-control bg-blue-50 text-blue-deep"><x-icon :name="$icon" size="18" /></span>
                    <div><p class="font-semibold">{{ $t }}</p><p class="text-sm text-ink-2">{{ $d }}</p></div>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.app>
