@php $isNew = ! $event->exists; $dt = fn ($f) => old($f, $event->$f?->format('Y-m-d\TH:i')); @endphp
<x-layouts.app :title="'Admin · '.($isNew ? 'Event baru' : 'Ubah event')" :bare="true">
    <x-admin-shell :section="$section" :pending="$pending" :flagged-count="$flaggedCount" :title="$isNew ? 'Buat <em>event</em>' : 'Ubah <em>event</em>'">
        <x-slot:actions>
            <a href="{{ route('admin.index', 'event') }}" class="btn btn-ghost btn-lg">Batal</a>
            <button form="event" class="btn btn-dark btn-lg">{{ $isNew ? 'Buat event' : 'Simpan perubahan' }}</button>
        </x-slot:actions>

        <form id="event" method="POST" action="{{ $isNew ? route('admin.events.store') : route('admin.events.save', $event) }}" class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-7" data-reveal>
            @csrf @unless ($isNew) @method('PUT') @endunless
            <x-admin-field name="name" label="Nama event" :value="$event->name" class="sm:col-span-2" placeholder="Pemilihan Duta Kampus 2027" />
            <x-admin-field name="organizer" label="Penyelenggara" :value="$event->organizer" placeholder="BEM Universitas" />
            <x-admin-field name="location" label="Lokasi" :value="$event->location" placeholder="Bandung" />
            <x-admin-field name="start_at" label="Voting dibuka" type="datetime-local" :value="$dt('start_at')" />
            <x-admin-field name="end_at" label="Voting ditutup" type="datetime-local" :value="$dt('end_at')" />
            <x-admin-field name="announced_at" label="Pengumuman (opsional)" type="datetime-local" :value="$dt('announced_at')" />
            <div>
                <label class="label" for="owner_id">Panitia pengelola</label>
                <select id="owner_id" name="owner_id" class="input">
                    <option value="">Belum ditentukan</option>
                    @foreach ($owners as $o)
                        <option value="{{ $o->id }}" @selected((int) old('owner_id', $event->owner_id) === $o->id)>{{ $o->name }}</option>
                    @endforeach
                </select>
                @error('owner_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            @foreach (['description' => ['Deskripsi', 4, true], 'rules' => ['Aturan main (opsional)', 3, false]] as $f => [$l, $rows, $req])
                <div class="sm:col-span-2">
                    <label class="label" for="{{ $f }}">{{ $l }}</label>
                    <textarea id="{{ $f }}" name="{{ $f }}" rows="{{ $rows }}" @class(['input py-3', 'border-danger' => $errors->has($f)])>{{ old($f, $event->$f) }}</textarea>
                    @error($f)<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <fieldset class="sm:col-span-2">
                <legend class="label">Warna banner</legend>
                <div class="flex gap-3">
                    @foreach (['blue' => 'bg-blue', 'pink' => 'bg-pink', 'navy' => 'bg-navy'] as $k => $c)
                        <label class="cursor-pointer">
                            <input type="radio" name="theme" value="{{ $k }}" class="peer sr-only" @checked(old('theme', $event->theme) === $k)>
                            <span class="block h-10 w-16 rounded-control {{ $c }} ring-offset-2 peer-checked:ring-3 peer-checked:ring-blue peer-focus-visible:ring-3 peer-focus-visible:ring-blue/40"></span>
                            <span class="sr-only">{{ ucfirst($k) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium sm:col-span-2">
                <input type="checkbox" name="is_published" value="1" class="size-5 rounded-[4px] accent-blue" @checked(old('is_published', $event->is_published))>Tayangkan ke publik
            </label>
        </form>
    </x-admin-shell>
</x-layouts.app>
