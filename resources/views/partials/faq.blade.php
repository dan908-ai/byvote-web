<div class="space-y-3">
    @foreach ([
        ['Berapa suara yang saya dapat dari setiap pembelian?', 'Minimal 2 suara. Kartu perdana memberi 2 suara, paket by.U 2 sampai 10 suara tergantung nilai paket, dan ballot 2 sampai 100 suara.'],
        ['Apakah suara bisa dipakai untuk beberapa kandidat?', 'Bisa. Suara tersimpan di Dompet Suara dan bebas kamu bagi ke kandidat dan event mana pun yang sedang buka.'],
        ['Berapa lama suara berlaku?', 'Suara berlaku 90 hari sejak didapat. Suara yang paling cepat kedaluwarsa otomatis dipakai lebih dulu.'],
        ['Apakah ada batas jumlah vote?', 'Maksimal 500 suara per akun per kategori per hari, supaya persaingan tetap adil.'],
        ['Apakah nomor HP saya terlihat publik?', 'Tidak. Nomor by.U tidak pernah ditampilkan. Kamu juga bisa menyembunyikan nama di feed dukungan.'],
    ] as $i => [$q, $a])
        <details class="card group p-5" @if($i === 0) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                {{ $q }}
                <span class="grid size-8 shrink-0 place-items-center rounded-control bg-cloud transition-transform group-open:rotate-45"><x-icon name="plus" size="16" /></span>
            </summary>
            <p class="mt-3 text-sm leading-relaxed text-ink-2">{{ $a }}</p>
        </details>
    @endforeach
</div>
