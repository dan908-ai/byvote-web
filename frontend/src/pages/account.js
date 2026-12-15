import { html, raw, cls } from '../lib/html.js';
import { api, auth } from '../lib/api.js';
import { angka, rupiah, sejak, sisa, tglJam, tglPendek } from '../lib/format.js';
import { $, showErrors, busy, formData, flash } from '../lib/ui.js';
import { refresh } from '../lib/nav.js';
import { icon, img, avatar } from '../components.js';

/* ---------------- Dompet Suara ---------------- */
export async function wallet({ query }) {
    const filter = ['masuk', 'keluar'].includes(query.get('filter')) ? query.get('filter') : 'semua';
    const d = await api('/wallet', { query: { filter: filter === 'semua' ? null : filter } });
    auth.user.balance = d.balance;

    const out = html`<section class="container-page pt-12">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="eyebrow">Dompet Suara</p>
                <h1 class="h-section mt-3">Suaramu, <em>siap</em> dipakai</h1>
                <p class="lead mt-3 max-w-xl">Semua suara dari kartu, paket, dan ballot terkumpul di sini. Bagi bebas ke kandidat mana pun.</p>
            </div>
            <a href="/toko" class="btn btn-outline shrink-0">Tambah suara</a>
        </div>
        <div class="mt-8 grid gap-5 lg:grid-cols-[1.15fr_1fr]">
            <div class="relative overflow-hidden rounded-card bg-gradient-to-br from-blue to-blue-deep p-6 text-white sm:p-8">
                <img src="${img('illus/ballot-box.webp')}" alt="" width="237" height="233" class="float absolute -right-4 -bottom-6 w-40 sm:w-56">
                <p class="flex items-center gap-2 text-sm font-medium">${icon('wallet', 16)}Saldo suara</p>
                <p class="mt-3 text-6xl font-bold tracking-tight tabular-nums"><span data-count-up="${d.balance}">${angka(d.balance)}</span> <span class="ml-1 text-lg font-medium tracking-normal">suara siap dipakai</span></p>
                ${d.expiring_soon > 0 ? html`<p class="mt-4 inline-flex items-center gap-2 rounded-control bg-yellow px-3 py-1.5 text-xs font-semibold text-navy">${icon('clock', 13)}${d.expiring_soon} suara berakhir dalam 7 hari</p>` : ''}
                <div class="relative mt-6 flex flex-wrap gap-3">
                    <a href="/event?status=buka" class="btn btn-primary">Pakai Suara</a>
                    <a href="/toko" class="btn border border-white bg-white text-navy hover:bg-cloud">Tambah Suara</a>
                </div>
            </div>
            <div class="grid gap-4">${[
                ['ticket.webp', 'bg-pink-50', 'Didapat bulan ini', angka(d.month_in), 'dari kartu, paket, dan ballot'],
                ['heart.webp', 'bg-blue-50', 'Diberikan bulan ini', angka(d.month_out), 'untuk ' + d.month_candidates + ' kandidat'],
                ['hourglass.svg', 'bg-yellow-50', 'Segera berakhir', angka(d.expiring_soon), 'dalam 7 hari ke depan'],
            ].map(([pic, tile, label, num, note]) => html`
                <div class="card flex items-center gap-4 p-4 sm:p-5">
                    <span class="grid size-16 shrink-0 place-items-center rounded-control ${tile}"><img src="${img('illus/' + pic)}" alt="" width="44" height="44" class="size-11 object-contain" loading="lazy"></span>
                    <div class="min-w-0"><p class="text-sm text-ink-2">${label}</p><p class="mt-0.5 text-2xl leading-tight font-bold tabular-nums">${num} <span class="text-sm font-medium text-ink-2">suara</span></p><p class="text-xs text-ink-3">${note}</p></div>
                </div>`)}</div>
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-[1.6fr_1fr]">
            <section class="card p-5 sm:p-6" aria-labelledby="riwayat" data-reveal>
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <h2 id="riwayat" class="text-lg font-semibold">Riwayat suara</h2>
                    <nav class="tabs" aria-label="Filter riwayat">${Object.entries({ semua: 'Semua', masuk: 'Masuk', keluar: 'Keluar' }).map(([k, l]) => html`
                        <a href="/dompet${k === 'semua' ? '' : '?filter=' + k}" class="tab !min-h-9" ${filter === k ? raw('aria-current="page"') : ''}>${l}</a>`)}</nav>
                </div>
                <ul class="mt-4 divide-y divide-line">${d.history.length ? d.history.map((h) => {
                    const [pic, tile] = h.type === 'out' ? ['heart.webp', 'bg-blue-50'] : h.source === 'bonus' ? ['star.webp', 'bg-yellow-50'] : ['ticket.webp', 'bg-pink-50'];
                    return html`<li class="flex items-center gap-3 py-3.5">
                        <span class="grid size-11 shrink-0 place-items-center rounded-control ${tile}"><img src="${img('illus/' + pic)}" alt="" width="28" height="28" class="size-7 object-contain" loading="lazy"></span>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold">${h.label}</p><p class="text-xs text-ink-3">${tglJam(h.at)}</p></div>
                        <span class="${cls('text-sm font-semibold tabular-nums', { 'text-success': h.type === 'in' })}">${h.type === 'in' ? '+' : '−'}${angka(h.amount)} suara</span>
                    </li>`;
                }) : html`<li class="py-8 text-center text-sm text-ink-3">Belum ada riwayat.</li>`}</ul>
            </section>
            <div class="space-y-6">
                ${d.expiring_soon > 0 ? html`<div class="rounded-card border border-yellow bg-yellow-50 p-5">
                    <p class="flex items-center gap-2 text-sm font-semibold text-[#8a6d00]"><img src="${img('illus/hourglass.svg')}" alt="" width="22" height="22" class="size-[22px]">Segera kedaluwarsa</p>
                    <p class="mt-2 text-sm">${d.expiring_soon} suara kamu berakhir dalam 7 hari. Yuk pakai sekarang.</p>
                    <a href="/event?status=buka" class="btn btn-dark btn-sm mt-4 w-full">Pakai sekarang</a>
                </div>` : ''}
                <section class="card p-5">
                    <h2 class="text-lg font-semibold">Event yang sedang buka</h2>
                    <ul class="mt-3 space-y-1">${d.open_events.length ? d.open_events.map((e) => html`<li>
                        <a href="/event/${e.slug}" class="flex min-h-14 items-center gap-3 rounded-control px-2 hover:bg-cloud">
                            <span class="grid size-11 shrink-0 place-items-center rounded-control bg-blue-50"><img src="${img('illus/ballot-box.webp')}" alt="" width="28" height="28" class="size-7 object-contain" loading="lazy"></span>
                            <span class="flex-1"><span class="block text-sm font-semibold">${e.name}</span><span class="block text-xs text-pink-deep">Tutup dalam ${sisa(e.end_at)}</span></span>
                            ${icon('chevron-right', 18, 'text-ink-3')}
                        </a></li>`) : html`<li class="text-sm text-ink-3">Belum ada event yang buka.</li>`}</ul>
                </section>
            </div>
        </div>
    </section>`;

    return { title: 'Dompet Suara', html: out };
}

/* ---------------- Akun ---------------- */
export async function account() {
    const d = await api('/account');
    const u = d.user;
    auth.user = u;

    const out = html`<section class="container-page pt-12">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-4">
                ${avatar({ name: u.name, photo: u.hide_name ? null : u.avatar, size: 64, extra: 'text-lg' })}
                <div><h1 class="text-3xl font-semibold tracking-tight">${u.name}</h1><p class="text-sm text-ink-3">${u.msisdn_masked}, ${angka(u.balance)} suara</p></div>
            </div>
            <div class="flex flex-wrap gap-2"><button type="button" class="btn btn-ghost" data-logout>${icon('logout', 16)}Keluar</button></div>
        </div>
        <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
            <form class="card h-fit p-6" data-profile>
                <h2 class="text-lg font-semibold">Profil &amp; privasi</h2>
                <label for="name" class="label mt-5">Nama tampilan</label>
                <input id="name" name="name" value="${u.name}" class="input" maxlength="60" required autocomplete="nickname">
                <label class="mt-4 flex min-h-11 cursor-pointer items-start gap-3 text-sm">
                    <input type="checkbox" name="hide_name" value="1" class="mt-0.5 size-5 accent-blue" ${u.hide_name ? raw('checked') : ''}>
                    <span>Sembunyikan nama saya di feed dan Top Pendukung<span class="block text-ink-3">Kamu akan tampil sebagai “Pendukung rahasia”.</span></span>
                </label>
                <button type="submit" class="btn btn-dark mt-5 w-full">Simpan</button>
            </form>
            <div class="space-y-6">
                <section class="card p-6">
                    <h2 class="text-lg font-semibold">Riwayat transaksi</h2>
                    <div class="mt-3 overflow-x-auto"><table class="w-full text-sm">
                        <thead><tr class="text-left text-xs text-ink-3"><th class="py-2 font-medium">Tanggal</th><th class="py-2 font-medium">Produk</th><th class="py-2 font-medium">Suara</th><th class="py-2 text-right font-medium">Total</th></tr></thead>
                        <tbody class="divide-y divide-line">${d.orders.length ? d.orders.map((o) => html`
                            <tr><td class="py-3 whitespace-nowrap text-ink-2">${tglPendek(o.created_at)}</td><td class="py-3"><a class="font-medium hover:text-blue-deep" href="/pesanan/${o.code}">${o.product?.name}</a></td><td class="py-3 text-success">+${o.vote_reward}</td><td class="py-3 text-right tabular-nums">${rupiah(o.total)}</td></tr>`)
                            : html`<tr><td colspan="4" class="py-6 text-center text-ink-3">Belum ada transaksi.</td></tr>`}</tbody>
                    </table></div>
                </section>
                <section class="card p-6">
                    <h2 class="text-lg font-semibold">Riwayat vote</h2>
                    <ul class="mt-3 divide-y divide-line">${d.votes.length ? d.votes.map((v) => html`
                        <li class="flex items-center justify-between gap-3 py-3 text-sm">
                            <div class="min-w-0"><a href="/event/${v.event.slug}/kandidat/${v.candidate.id}" class="font-medium hover:text-blue-deep">${v.candidate.name}</a><p class="truncate text-xs text-ink-3">${v.event.name}, ${sejak(v.created_at)}</p></div>
                            <span class="font-semibold tabular-nums">−${v.amount}</span>
                        </li>`) : html`<li class="py-6 text-center text-sm text-ink-3">Belum ada vote.</li>`}</ul>
                </section>
            </div>
        </div>
    </section>`;

    return {
        title: 'Akun Saya',
        html: out,
        mount(root) {
            const form = $('[data-profile]', root);
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                busy(form, async () => {
                    try {
                        const res = await api('/account', { method: 'PUT', body: formData(form) });
                        auth.user = res.user;
                        flash(res.message);
                        refresh();
                    } catch (err) { showErrors(form, err); }
                });
            });
        },
    };
}
