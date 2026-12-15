import { html } from '../lib/html.js';
import { faq } from '../components.js';

export default async function help() {
    const steps = [
        'Masuk dengan nomor HP dan kode OTP.',
        'Beli kartu perdana, paket, atau ballot di menu Dapatkan Suara. Minimal 2 suara masuk ke Dompet Suara.',
        'Buka event yang berstatus Buka, pilih kategori, lalu tekan Vote pada kandidat.',
        'Atur jumlah suara, tulis pesan dukungan bila mau, lalu tekan Kirim Dukungan.',
    ];
    const out = html`<section class="container-page max-w-4xl pt-12">
        <p class="eyebrow">Bantuan</p>
        <h1 class="h-section mt-3">Ada yang bisa kami <em>bantu</em>?</h1>
        <div id="cara-vote" class="card mt-8 scroll-mt-24 p-6 sm:p-8">
            <h2 class="text-xl font-semibold">Cara vote</h2>
            <ol class="mt-4 space-y-3 text-ink-2">${steps.map((s, i) => html`<li class="flex gap-3"><span class="grid size-7 shrink-0 place-items-center rounded-control bg-blue-50 text-sm font-bold text-blue-deep">${i + 1}</span>${s}</li>`)}</ol>
        </div>
        <div class="mt-6">${faq()}</div>
        <div id="syarat" class="card mt-6 scroll-mt-24 p-6 sm:p-8">
            <h2 class="text-xl font-semibold">Syarat &amp; ketentuan</h2>
            <ul class="mt-4 list-disc space-y-2 pl-5 text-ink-2">
                <li>Setiap transaksi sukses memberi minimal 2 suara. Suara masuk setelah pembayaran berhasil.</li>
                <li>Suara berlaku 90 hari, tidak bisa ditarik kembali, diuangkan, atau dipindahkan ke akun lain.</li>
                <li>Voting hanya bisa dilakukan saat event berstatus Buka. Batas 500 suara per akun per kategori per hari.</li>
                <li>Pesan dukungan maksimal 100 karakter dan disaring dari kata kasar. Admin bisa menyembunyikan pesan yang melanggar.</li>
                <li>Satu nomor untuk satu akun. Kartu perdana memberi suara sambutan sekali per nomor.</li>
                <li>Panitia dan admin bisa membekukan suara yang mencurigakan sebelum hasil final diumumkan.</li>
            </ul>
        </div>
        <div id="privasi" class="card mt-6 scroll-mt-24 p-6 sm:p-8">
            <h2 class="text-xl font-semibold">Kebijakan privasi</h2>
            <p class="mt-4 leading-relaxed text-ink-2">Nomormu hanya dipakai untuk masuk dan tidak pernah ditampilkan publik. Nama tampilan bisa kamu sembunyikan dari feed. Kami mencatat aktivitas penting (masuk, transaksi, vote) di audit log untuk mencegah kecurangan. Ini adalah situs prototipe untuk tugas tim; jangan memasukkan data pribadi yang sensitif.</p>
        </div>
    </section>`;
    return { title: 'Bantuan', html: out };
}
