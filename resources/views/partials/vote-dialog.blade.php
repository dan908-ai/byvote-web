@php $balance = $navBalance ?? auth()->user()->voteBalance(); @endphp
<dialog id="vote-dialog" class="sheet" aria-labelledby="vote-title">
    {{-- Saldo cukup: form vote --}}
    <form method="POST" action="" class="p-6" data-vote-form @if($balance < 1) hidden @endif>
        @csrf
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm text-ink-3">Kirim dukungan untuk</p>
                <h2 id="vote-title" class="text-xl font-semibold" data-vote-name>Kandidat</h2>
            </div>
            <button type="button" class="btn btn-ghost btn-icon -mt-2 -mr-2" data-dialog-close aria-label="Tutup"><x-icon name="x" /></button>
        </div>

        <div class="mt-5 flex items-center justify-between rounded-card bg-cloud px-4 py-3 text-sm">
            <span class="text-ink-2">Saldo kamu</span>
            <span class="font-bold tabular-nums"><span data-balance>{{ angka($balance) }}</span> suara</span>
        </div>

        <label for="vote-amount" class="label mt-5">Jumlah suara</label>
        <div class="flex items-center gap-2">
            <button type="button" class="btn btn-outline btn-icon" data-step="-1" aria-label="Kurangi"><x-icon name="minus" /></button>
            <input id="vote-amount" name="amount" type="number" inputmode="numeric" min="1" max="{{ min($balance, 500) }}" value="{{ min(2, max(1, $balance)) }}"
                   class="input text-center text-lg font-bold tabular-nums" data-amount required>
            <button type="button" class="btn btn-outline btn-icon" data-step="1" aria-label="Tambah"><x-icon name="plus" /></button>
        </div>
        <div class="mt-3 grid grid-cols-4 gap-2">
            @foreach ([2, 5, 10] as $n)
                <button type="button" class="btn btn-outline btn-sm" data-preset="{{ $n }}">{{ $n }}</button>
            @endforeach
            <button type="button" class="btn btn-outline btn-sm" data-preset="max">Semua</button>
        </div>

        <label for="vote-message" class="label mt-5">Pesan dukungan <span class="font-normal text-ink-3">(opsional)</span></label>
        <textarea id="vote-message" name="message" maxlength="100" rows="2" class="input py-3" placeholder="Semangat, kamu pasti bisa!" data-message></textarea>
        <p class="mt-1 text-right text-xs text-ink-3"><span data-count>0</span>/100</p>

        <label class="mt-2 flex min-h-11 cursor-pointer items-center gap-3 text-sm">
            <input type="checkbox" name="anonymous" value="1" class="size-5 rounded-[4px] accent-blue">
            Sembunyikan nama saya di feed
        </label>

        <p class="mt-3 text-xs leading-relaxed text-ink-3">Suara yang sudah dikirim tidak bisa ditarik kembali.</p>
        <button type="submit" class="btn btn-primary btn-lg mt-4 w-full">Kirim Dukungan</button>
    </form>

    {{-- Saldo habis: Flow B --}}
    <div class="p-6" data-vote-empty @if($balance >= 1) hidden @endif>
        <div class="flex items-start justify-between gap-4">
            <h2 class="text-xl font-semibold">Suara kamu habis</h2>
            <button type="button" class="btn btn-ghost btn-icon -mt-2 -mr-2" data-dialog-close aria-label="Tutup"><x-icon name="x" /></button>
        </div>
        <p class="mt-2 text-sm leading-relaxed text-ink-2">Ambil paket by.U atau ballot buat lanjut dukung. Setelah bayar, kamu langsung kembali ke kandidat ini.</p>
        <div class="mt-5 grid gap-3">
            <a href="{{ route('checkout.create', 'ballot-fan') }}" class="btn btn-primary btn-lg w-full" data-return-link>Beli Ballot Fan · 10 suara · Rp 9.000</a>
            <a href="{{ route('checkout.create', 'paket-25gb') }}" class="btn btn-outline btn-lg w-full" data-return-link>Paket 25GB · 5 suara · Rp 50.000</a>
        </div>
    </div>
</dialog>
