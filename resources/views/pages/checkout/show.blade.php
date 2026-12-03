<x-layouts.app title="Status Pembayaran">
    <section class="container-page max-w-xl pt-12">
        <div class="card p-8 text-center">
            @if ($order->isPaid())
                <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" class="mx-auto w-32">
                <p class="mt-2 text-sm font-semibold text-success">Pembayaran berhasil</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight">+{{ $order->vote_reward }} suara masuk ke Dompet Suara</h1>
                <p class="mt-3 text-ink-2">Saldo kamu sekarang <strong class="tabular-nums">{{ angka($balance) }} suara</strong>.</p>
            @else
                <h1 class="text-3xl font-semibold">Pembayaran {{ $order->status === 'failed' ? 'gagal' : 'menunggu' }}</h1>
            @endif

            <dl class="mt-6 space-y-2 rounded-card bg-cloud p-4 text-left text-sm">
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Produk</dt><dd class="font-medium">{{ $order->product->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Total</dt><dd class="font-medium tabular-nums">{{ rupiah($order->total) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Metode</dt><dd class="font-medium">{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Kode pesanan</dt><dd class="font-mono text-xs">{{ $order->code }}</dd></div>
            </dl>

            <div class="mt-6 grid gap-3">
                @if ($returnTo)
                    <a href="{{ route('events.show', ['event' => $returnTo->category->event, 'kategori' => $returnTo->category_id, 'vote' => $returnTo->id]) }}" class="btn btn-primary btn-lg">Lanjut vote {{ $returnTo->name }} <x-icon name="arrow-right" size="18" /></a>
                @else
                    <a href="{{ route('events.index', ['status' => 'buka']) }}" class="btn btn-primary btn-lg">Pakai suara sekarang <x-icon name="arrow-right" size="18" /></a>
                @endif
                <a href="{{ route('wallet') }}" class="btn btn-outline btn-lg">Lihat Dompet Suara</a>
            </div>
        </div>
    </section>
</x-layouts.app>
