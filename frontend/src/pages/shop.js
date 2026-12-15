import { html, raw, cls } from '../lib/html.js';
import { api, auth } from '../lib/api.js';
import { angka, rupiah } from '../lib/format.js';
import { $, showErrors, busy, formData } from '../lib/ui.js';
import { go } from '../lib/nav.js';
import { icon, img, productCard } from '../components.js';

/* ---------------- Toko / Dapatkan Suara ---------------- */
export async function shop({ query }) {
    const d = await api('/shop');
    const focus = ['kartu', 'paket', 'ballot'].includes(query.get('tab')) ? query.get('tab') : null;
    const cur = focus || 'paket';
    const balance = auth.user?.balance;
    const base = d.ballot[0] ? d.ballot[0].price / Math.max(1, d.ballot[0].vote_reward) : 0;
    const [main, ...altKartu] = d.kartu;

    const out = html`
    <section class="container-page pt-12 sm:pt-16">
        <div class="flex flex-col justify-between gap-8 lg:flex-row lg:items-end">
            <div class="max-w-[640px]">
                <p class="eyebrow">Dapatkan Suara</p>
                <h1 class="h-section mt-4">Belanja seperti biasa, dapat <em>suara</em></h1>
                <p class="lead mt-4">Pilih yang kamu butuh. Setiap transaksi memberi minimal 2 suara, langsung masuk dompet.</p>
            </div>
            ${balance !== undefined
                ? html`<a href="/dompet" class="lift w-full rounded-card bg-yellow p-5 sm:w-[260px]"><p class="text-xs font-medium">Saldo Dompet Suara</p>
                    <p class="mt-1 text-[40px] leading-none font-bold"><span data-count-up="${balance}">${angka(balance)}</span> <span class="text-sm font-medium">suara</span></p></a>`
                : html`<a href="/masuk" class="lift w-full rounded-card bg-yellow p-5 sm:w-[260px]"><p class="text-xs font-medium">Pengguna baru?</p>
                    <p class="mt-1 text-2xl font-bold">+2 suara sambutan</p><p class="mt-1 text-xs">Masuk dulu untuk klaim.</p></a>`}
        </div>
        <nav class="mt-8 inline-flex flex-wrap gap-1 rounded-control border border-line bg-white p-1" aria-label="Jenis produk">
            ${[['kartu', 'Kartu Perdana', '+2'], ['paket', 'Paket Data', '2–10'], ['ballot', 'Ballot', '2–100']].map(([k, l, hint]) => html`
                <a href="#${k}" class="${cls('tab gap-2', { 'bg-navy !text-white': k === cur })}">${l}
                    <span class="${cls('rounded-[4px] px-1.5 py-0.5 text-[11px]', k === cur ? 'bg-blue-deep text-white' : 'text-ink-3')}">${hint}</span></a>`)}
        </nav>
    </section>

    <section id="paket" class="container-page scroll-mt-24 py-16 sm:py-20">
        <div data-reveal><h2 class="h-section">Paket <em>data</em></h2><p class="mt-2 text-ink-2">Kuotanya kepakai, suaranya bonus. Makin besar paket, makin banyak suara.</p></div>
        <div class="mt-10 grid items-center gap-5 md:grid-cols-3">${d.paket.map((p, i) => html`<div data-reveal style="--i:${i}">${productCard(p, p.is_featured)}</div>`)}</div>
    </section>

    <section id="ballot" class="scroll-mt-24 bg-navy py-16 text-white sm:py-24">
        <div class="container-page">
            <div data-reveal><p class="eyebrow !text-[#7fd0f5]">Ballot</p><h2 class="h-section mt-4">Cuma mau <em>vote</em>? Ambil ballot.</h2><p class="mt-3 text-white/80">Tanpa kuota, langsung jadi suara. Makin banyak, makin hemat.</p></div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">${d.ballot.map((b, i) => {
                const save = base ? Math.round(100 - (b.price / b.vote_reward) / base * 100) : 0;
                return html`<article class="${cls('lift flex flex-col rounded-card p-6', b.is_featured ? 'bg-yellow text-navy' : 'bg-navy-700')}" data-reveal style="--i:${i}">
                    <div class="h-6">${b.is_featured ? html`<span class="badge bg-navy text-white">Paling laris</span>`
                        : save > 0 ? html`<span class="badge badge-dot bg-yellow text-navy">Hemat ${save}%</span>` : html`<span class="text-sm font-medium text-white/80">${b.name}</span>`}</div>
                    <p class="mt-6 flex items-baseline gap-2"><span class="text-[56px] leading-none font-semibold tabular-nums">${b.vote_reward}</span><span class="${cls('text-sm', { 'text-white/75': !b.is_featured })}">suara</span></p>
                    <p class="mt-3 text-xl font-bold">${rupiah(b.price)}</p>
                    <a href="/checkout/${b.slug}" class="${cls('btn btn-sm mt-6 w-fit', b.is_featured ? 'btn-dark' : 'btn-primary')}">Beli ballot</a>
                </article>`;
            })}</div>
        </div>
    </section>

    ${main ? html`<section id="kartu" class="container-page grid scroll-mt-24 items-center gap-10 py-16 sm:py-24 lg:grid-cols-2 lg:gap-14">
        <div class="grid h-[340px] place-items-center overflow-hidden rounded-card bg-gradient-to-b from-[#2fb5ec] to-[#c9eefc] sm:h-[420px]" data-reveal="left">
            <img src="${img('illus/sim-card.webp')}" alt="" width="152" height="172" loading="lazy" class="float w-[220px] sm:w-[300px]" style="--r:-6deg">
        </div>
        <div data-reveal="right">
            <p class="eyebrow">Kartu Perdana</p>
            <h2 class="h-section mt-4">Nomor baru, <em>suara</em> pertama</h2>
            <p class="mt-3 max-w-md text-ink-2">Pilih nomor favoritmu dan langsung dapat 2 suara sambutan.</p>
            <fieldset class="mt-6"><legend class="label">Pilih nomor <span class="font-normal text-ink-3">(contoh)</span></legend>
                <div class="flex flex-wrap gap-2">${['0851-2026-0707', '0851-8888-2410', '0851-1212-3030', '0851-7777-0526'].map((n, i) => html`
                    <label class="cursor-pointer"><input type="radio" name="nomor" value="${n}" class="peer sr-only" ${i === 0 ? raw('checked') : ''}>
                        <span class="inline-flex min-h-11 items-center gap-2 rounded-control border border-line bg-white px-3.5 text-sm font-medium tabular-nums transition-colors peer-checked:border-blue peer-checked:bg-blue-50 peer-focus-visible:ring-3 peer-focus-visible:ring-blue/30">${icon('sim', 15)}${n}</span></label>`)}</div>
            </fieldset>
            <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
                <div><p class="flex items-center gap-2"><span class="text-[28px] font-bold tabular-nums">${rupiah(main.price)}</span><span class="vote-chip">${icon('ballot', 13)}+${main.vote_reward} suara</span></p>
                    <p class="text-xs text-ink-3">termasuk kuota ${main.quota_label}</p></div>
                <a href="/checkout/${main.slug}" class="btn btn-dark btn-lg">Beli kartu</a>
            </div>
            ${altKartu.map((a) => html`<a href="/checkout/${a.slug}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-blue-deep hover:underline">Atau ${a.name}, ${rupiah(a.price)}</a>`)}
        </div>
    </section>` : ''}

    <section class="container-page">
        <div class="card overflow-hidden p-6 sm:p-8" data-reveal>
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center"><h2 class="text-2xl font-semibold">Cara hitung suara</h2><p class="text-xs text-ink-3">Suara masuk setelah bayar, berlaku 90 hari</p></div>
            <div class="mt-6 overflow-x-auto"><table class="w-full min-w-[520px] text-sm">
                <thead><tr class="bg-cloud text-left text-xs text-ink-3"><th class="rounded-l-control px-4 py-3 font-medium">Produk</th><th class="px-4 py-3 font-medium">Contoh harga</th><th class="rounded-r-control px-4 py-3 text-right font-medium">Suara didapat</th></tr></thead>
                <tbody class="divide-y divide-line">${[['Kartu perdana', 'Rp 15.000', '2'], ['Paket ≤ Rp 30.000', 'Rp 25.000', '2'], ['Paket Rp 30.001 – 75.000', 'Rp 50.000', '5'], ['Paket > Rp 75.000', 'Rp 100.000', '10'], ['Ballot Starter / Fan / Super Fan / Ultimate', 'Rp 2.000 – 75.000', '2 / 10 / 50 / 100']].map(([a, b, c]) => html`
                    <tr><td class="px-4 py-3.5">${a}</td><td class="px-4 py-3.5 text-ink-2 tabular-nums">${b}</td><td class="px-4 py-3.5 text-right font-semibold text-blue-deep tabular-nums">${c}</td></tr>`)}</tbody>
            </table></div>
        </div>
    </section>`;

    return {
        title: 'Dapatkan Suara',
        html: out,
        mount() { if (focus && !location.hash) requestAnimationFrame(() => document.getElementById(focus)?.scrollIntoView({ block: 'start' })); },
    };
}

/* ---------------- Checkout ---------------- */
export async function checkout({ params, query }) {
    const kembali = query.get('kembali');
    const [{ product: p }, { methods }, back] = await Promise.all([
        api('/products/' + params.slug),
        api('/payment-methods'),
        kembali && /^\d+$/.test(kembali) ? api(`/candidates/${kembali}/return`).catch(() => null) : null,
    ]);

    const out = html`<section class="container-page max-w-3xl pt-10">
        <a href="/toko?tab=${p.type}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-ink-2 hover:text-navy">${icon('chevron-left', 16)}Kembali ke toko</a>
        <h1 class="h-section mt-2">Checkout</h1>
        ${back ? html`<p class="mt-4 rounded-card bg-blue-50 p-4 text-sm text-navy">Setelah pembayaran berhasil, kamu langsung kembali untuk vote <strong>${back.name}</strong>.</p>` : ''}
        <form class="mt-6 grid gap-6 md:grid-cols-[1fr_300px]" data-checkout>
            <fieldset class="card p-6">
                <legend class="sr-only">Metode pembayaran</legend>
                <h2 class="text-lg font-semibold">Metode pembayaran</h2>
                <p class="mt-1 text-sm text-ink-3">Simulasi. Tidak ada uang yang ditarik.</p>
                <div class="mt-4 space-y-3" data-field>${methods.map((m, i) => html`
                    <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-control border border-line px-4 has-[:checked]:border-blue has-[:checked]:bg-blue-50">
                        <input type="radio" name="payment_method" value="${m.key}" class="size-5 accent-blue" ${i === 0 ? raw('checked') : ''}><span class="text-sm font-medium">${m.label}</span>
                    </label>`)}</div>
            </fieldset>
            <aside class="card h-fit p-6">
                <h2 class="text-lg font-semibold">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-ink-2">${p.name}</dt><dd class="font-semibold tabular-nums">${rupiah(p.price)}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-2">Suara didapat</dt><dd><span class="vote-chip">+${p.vote_reward} suara</span></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-2">Saldo sekarang</dt><dd class="tabular-nums">${angka(auth.user.balance)} suara</dd></div>
                </dl>
                <hr class="my-4 border-line">
                <div class="flex justify-between text-base font-bold"><span>Total</span><span class="tabular-nums">${rupiah(p.price)}</span></div>
                <button type="submit" class="btn btn-primary btn-lg mt-6 w-full">Bayar ${rupiah(p.price)}</button>
            </aside>
        </form>
    </section>`;

    return {
        title: 'Checkout',
        html: out,
        mount(root) {
            const form = $('[data-checkout]', root);
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                busy(form, async () => {
                    try {
                        const res = await api('/checkout/' + p.slug, { method: 'POST', body: formData(form) });
                        auth.user.balance = res.balance;
                        go(`/pesanan/${res.order.code}${back ? '?kembali=' + back.id : ''}`);
                    } catch (err) { showErrors(form, err); }
                });
            });
        },
    };
}

/* ---------------- Status pesanan ---------------- */
export async function orderShow({ params, query }) {
    const kembali = query.get('kembali');
    const [{ order: o, balance }, back] = await Promise.all([
        api('/orders/' + params.code),
        kembali && /^\d+$/.test(kembali) ? api(`/candidates/${kembali}/return`).catch(() => null) : null,
    ]);
    auth.user.balance = balance;

    const out = html`<section class="container-page max-w-xl pt-12">
        <div class="card p-8 text-center">
            ${o.status === 'paid'
                ? html`<img src="${img('illus/ballot-box.webp')}" alt="" width="237" height="233" class="mx-auto w-32">
                    <p class="mt-2 text-sm font-semibold text-success">Pembayaran berhasil</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">+${o.vote_reward} suara masuk ke Dompet Suara</h1>
                    <p class="mt-3 text-ink-2">Saldo kamu sekarang <strong class="tabular-nums">${angka(balance)} suara</strong>.</p>`
                : html`<h1 class="text-3xl font-semibold">Pembayaran ${o.status === 'failed' ? 'gagal' : 'menunggu'}</h1>`}
            <dl class="mt-6 space-y-2 rounded-card bg-cloud p-4 text-left text-sm">
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Produk</dt><dd class="font-medium">${o.product?.name}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Total</dt><dd class="font-medium tabular-nums">${rupiah(o.total)}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Metode</dt><dd class="font-medium">${o.payment_label}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-ink-3">Kode pesanan</dt><dd class="font-mono text-xs">${o.code}</dd></div>
            </dl>
            <div class="mt-6 grid gap-3">
                ${back ? html`<a href="/event/${back.event_slug}?kategori=${back.category_id}&vote=${back.id}" class="btn btn-primary btn-lg">Lanjut vote ${back.name}</a>`
                    : html`<a href="/event?status=buka" class="btn btn-primary btn-lg">Pakai suara sekarang</a>`}
                <a href="/dompet" class="btn btn-outline btn-lg">Lihat Dompet Suara</a>
            </div>
        </div>
    </section>`;

    return { title: 'Status Pembayaran', html: out };
}
