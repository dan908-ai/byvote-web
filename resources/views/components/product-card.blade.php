@props(['product', 'highlight' => false])
<article @class(['card lift relative flex flex-col p-6', 'border-2 !border-blue lg:py-8' => $highlight])>
    <div class="flex items-start justify-between gap-3">
        <span class="grid size-11 place-items-center rounded-control bg-blue-50 text-blue-deep">
            <x-icon :name="$product->type === 'kartu' ? 'sim' : ($product->type === 'ballot' ? 'ballot' : 'signal')" size="20" />
        </span>
        @if ($highlight)<span class="badge bg-yellow text-navy">Paling laris</span>@endif
    </div>
    <h3 class="mt-5 text-lg font-semibold">{{ $product->name }}</h3>
    <p class="mt-2 flex items-baseline gap-1.5">
        <span class="text-[28px] font-bold tracking-tight tabular-nums">{{ $product->formattedPrice() }}</span>
        @if ($product->validity_days)<span class="text-sm text-ink-3">/{{ $product->validity_days }} hari</span>@endif
    </p>
    <p class="mt-3"><span class="vote-chip"><x-icon name="ballot" size="14" />+{{ $product->vote_reward }} suara</span></p>
    <hr class="my-5 border-line">
    <ul class="flex-1 space-y-2.5 text-sm text-ink-2">
        @foreach ($product->features ?? [] as $f)
            <li class="flex gap-2.5"><x-icon name="check" size="16" class="mt-0.5 text-success" />{{ $f }}</li>
        @endforeach
    </ul>
    <a href="{{ route('checkout.create', $product) }}" class="btn {{ $highlight ? 'btn-primary' : 'btn-dark' }} mt-6 w-full">
        Beli & dapat suara <x-icon name="arrow-up-right" size="16" />
    </a>
</article>
