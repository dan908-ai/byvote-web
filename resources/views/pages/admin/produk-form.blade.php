@php $isNew = ! $product->exists; @endphp
<x-layouts.app :title="'Admin · '.($isNew ? 'Produk baru' : 'Ubah produk')" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" :title="$isNew ? 'Tambah <em>produk</em>' : 'Ubah <em>produk</em>'">
        <x-slot:actions>
            <a href="{{ route('admin.index', 'konversi') }}" class="btn btn-ghost btn-lg">Batal</a>
            <button form="produk" class="btn btn-dark btn-lg">{{ $isNew ? 'Simpan produk' : 'Simpan perubahan' }}</button>
        </x-slot:actions>

        <form id="produk" method="POST" action="{{ $isNew ? route('admin.products.store') : route('admin.products.save', $product) }}" class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-7" data-reveal>
            @csrf @unless ($isNew) @method('PUT') @endunless
            <x-admin-field name="name" label="Nama produk" :value="$product->name" class="sm:col-span-2" placeholder="Paket Data 25 GB" />
            <div>
                <label class="label" for="type">Jenis</label>
                <select id="type" name="type" class="input">
                    @foreach (\App\Models\Product::TYPES as $k => $v)
                        <option value="{{ $k }}" @selected(old('type', $product->type) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <x-admin-field name="price" label="Harga (Rp)" type="number" :value="$product->price" placeholder="50000" />
            <x-admin-field name="vote_reward" label="Suara didapat" type="number" :value="$product->vote_reward" hint="Minimal 2 suara." />
            <x-admin-field name="quota_label" label="Kuota (opsional)" :value="$product->quota_label" placeholder="25 GB" />
            <x-admin-field name="validity_days" label="Masa aktif, hari (opsional)" type="number" :value="$product->validity_days" placeholder="30" />
            <x-admin-field name="sort" label="Urutan tampil" type="number" :value="$product->sort" hint="Angka kecil tampil lebih dulu." />
            <div class="sm:col-span-2">
                <label class="label" for="features">Keunggulan (satu per baris)</label>
                <textarea id="features" name="features" rows="3" class="input py-3" placeholder="Kuota utama 24 jam">{{ old('features', implode("\n", $product->features ?? [])) }}</textarea>
                @error('features')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap gap-6 sm:col-span-2">
                @foreach (['is_active' => 'Aktif dan bisa dibeli', 'is_featured' => 'Tandai sebagai unggulan'] as $f => $l)
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium">
                        <input type="checkbox" name="{{ $f }}" value="1" class="size-5 rounded-[4px] accent-blue" @checked(old($f, $product->$f))>{{ $l }}
                    </label>
                @endforeach
            </div>
        </form>
    </x-admin-shell>
</x-layouts.app>
