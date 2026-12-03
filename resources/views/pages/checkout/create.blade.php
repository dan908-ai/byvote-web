<x-layouts.app title="Checkout">
    <section class="container-page max-w-3xl pt-10">
        <a href="{{ route('shop', ['tab' => $product->type]) }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-ink-2 hover:text-navy"><x-icon name="chevron-left" size="16" />Kembali ke toko</a>
        <h1 class="h-section mt-2">Checkout</h1>

        @if ($returnTo)
            <p class="mt-4 rounded-card bg-blue-50 p-4 text-sm text-navy">Setelah pembayaran berhasil, kamu langsung kembali untuk vote <strong>{{ $returnTo->name }}</strong>.</p>
        @endif

        <form method="POST" action="{{ route('checkout.store', $product) }}" class="mt-6 grid gap-6 md:grid-cols-[1fr_300px]">
            @csrf
            @if ($returnTo)<input type="hidden" name="kembali" value="{{ $returnTo->id }}">@endif
            <fieldset class="card p-6">
                <legend class="sr-only">Metode pembayaran</legend>
                <h2 class="text-lg font-semibold">Metode pembayaran</h2>
                <p class="mt-1 text-sm text-ink-3">Simulasi. Tidak ada uang yang ditarik.</p>
                <div class="mt-4 space-y-3">
                    @foreach (\App\Models\Order::PAYMENT_METHODS as $key => $label)
                        <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-control border border-line px-4 has-[:checked]:border-blue has-[:checked]:bg-blue-50">
                            <input type="radio" name="payment_method" value="{{ $key }}" class="size-5 accent-blue" @checked(old('payment_method', 'ewallet') === $key)>
                            <span class="text-sm font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>

            <aside class="card h-fit p-6">
                <h2 class="text-lg font-semibold">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-ink-2">{{ $product->name }}</dt><dd class="font-semibold tabular-nums">{{ $product->formattedPrice() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-2">Suara didapat</dt><dd><span class="vote-chip">+{{ $product->vote_reward }} suara</span></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-2">Saldo sekarang</dt><dd class="tabular-nums">{{ angka($balance) }} suara</dd></div>
                </dl>
                <hr class="my-4 border-line">
                <div class="flex justify-between text-base font-bold"><span>Total</span><span class="tabular-nums">{{ $product->formattedPrice() }}</span></div>
                <button type="submit" class="btn btn-primary btn-lg mt-6 w-full">Bayar {{ $product->formattedPrice() }}</button>
            </aside>
        </form>
    </section>
</x-layouts.app>
