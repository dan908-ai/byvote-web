<x-layouts.app title="Admin · Aturan konversi" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" title="Aturan <em>konversi</em> suara">
        <x-slot:actions>
            <a href="{{ route('admin.products.create') }}" class="btn btn-outline btn-lg"><x-icon name="plus" size="16" />Tambah produk</a>
            <button form="konversi" class="btn btn-dark btn-lg">Simpan perubahan</button>
        </x-slot:actions>

        <form id="konversi" method="POST" action="{{ route('admin.products.update') }}" class="card p-4 sm:p-7" data-reveal>
            @csrf @method('PUT')
            @if ($errors->any())
                <p class="mb-4 rounded-control bg-pink-50 px-4 py-3 text-sm text-pink-deep" role="alert">Suara per produk minimal 2 dan maksimal 1.000.</p>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr class="bg-cloud text-left text-xs text-ink-3">
                            <th class="rounded-l-control px-4 py-3.5 font-medium">Produk</th>
                            <th class="px-4 py-3.5 font-medium">Jenis</th>
                            <th class="px-4 py-3.5 text-right font-medium">Harga</th>
                            <th class="px-4 py-3.5 text-right font-medium">Rp / suara</th>
                            <th class="px-4 py-3.5 text-center font-medium">Suara</th>
                            <th class="px-4 py-3.5 text-center font-medium">Aktif</th>
                            <th class="rounded-r-control px-4 py-3.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($products as $p)
                            <tr class="transition-colors hover:bg-cloud/60" data-conv-row data-price="{{ $p->price }}">
                                <td class="px-4 py-4 text-base font-medium">{{ $p->name }}</td>
                                <td class="px-4 py-4 text-ink-2">{{ $p->typeLabel() }}</td>
                                <td class="px-4 py-4 text-right text-ink-2 tabular-nums">{{ $p->formattedPrice() }}</td>
                                <td class="px-4 py-4 text-right text-ink-3 tabular-nums" data-conv-rate>{{ angka(intdiv($p->price, max(1, $p->vote_reward))) }}</td>
                                <td class="px-4 py-4">
                                    <div class="mx-auto flex w-fit items-center rounded-control bg-cloud">
                                        <button type="button" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-line" data-conv-step="-1" aria-label="Kurangi suara {{ $p->name }}"><x-icon name="minus" size="14" /></button>
                                        <input type="number" name="products[{{ $p->id }}][vote_reward]" value="{{ old("products.$p->id.vote_reward", $p->vote_reward) }}" min="2" max="1000" inputmode="numeric"
                                               class="w-12 bg-transparent text-center font-semibold tabular-nums [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none" aria-label="Suara untuk {{ $p->name }}">
                                        <button type="button" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-line" data-conv-step="1" aria-label="Tambah suara {{ $p->name }}"><x-icon name="plus" size="14" /></button>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <label class="relative inline-flex cursor-pointer">
                                        <input type="hidden" name="products[{{ $p->id }}][is_active]" value="0">
                                        <input type="checkbox" name="products[{{ $p->id }}][is_active]" value="1" class="peer sr-only" @checked($p->is_active) aria-label="Aktifkan {{ $p->name }}">
                                        <span class="h-7 w-12 rounded-full bg-line transition-colors peer-checked:bg-blue peer-focus-visible:ring-3 peer-focus-visible:ring-blue/30"></span>
                                        <span class="absolute top-1 left-1 size-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                                    </label>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('admin.products.edit', $p) }}" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-cloud hover:text-navy" aria-label="Ubah {{ $p->name }}"><x-icon name="pencil" size="16" /></a>
                                        <button form="hapus-{{ $p->id }}" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-pink-50 hover:text-pink-deep" aria-label="Hapus {{ $p->name }}"><x-icon name="trash" size="16" /></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-5 flex items-start gap-2 text-xs text-ink-3"><x-icon name="info" size="14" class="mt-0.5" />Aturan baru berlaku untuk transaksi berikutnya. Setiap perubahan tercatat di audit log. Minimal 2 suara per produk.</p>
        </form>
        @foreach ($products as $p)
            <form id="hapus-{{ $p->id }}" method="POST" action="{{ route('admin.products.destroy', $p) }}" data-confirm="Hapus produk “{{ $p->name }}”? Jika sudah ada transaksi, produk hanya dinonaktifkan.">@csrf @method('DELETE')</form>
        @endforeach
    </x-admin-shell>
</x-layouts.app>
