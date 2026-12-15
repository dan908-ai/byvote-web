import { html, raw, cls } from '../lib/html.js';
import { api, auth } from '../lib/api.js';
import { angka, rupiah, sejak, periode, jam, toLocalInput } from '../lib/format.js';
import { $, $$, showErrors, busy, formData, flash, toast, confirmDelete, replay } from '../lib/ui.js';
import { go, refresh } from '../lib/nav.js';
import { icon, avatar, barChart, pagination, statusBadge } from '../components.js';
import { adminShell, ADMIN_SECTIONS } from '../layout.js';

async function shell(section, title, body, actions = '') {
    const c = await api('/admin/counts').catch(() => ({ pending: 0, flagged: 0 }));
    const nav = Object.entries(ADMIN_SECTIONS).map(([k, [label, ic]]) => ['/admin/' + k, label, ic, k === section, { moderasi: c.pending, akun: c.flagged }[k] || 0]);
    return adminShell({ role: 'admin', eyebrow: 'Admin', title, nav, actions, body });
}

/** Jalankan aksi admin lalu tampilkan pesannya dan muat ulang data. */
async function act(promise) {
    try { const res = await promise; flash(res?.message || 'Tersimpan.'); refresh(); } catch (err) { toast(err.message); }
}

/** Satu tombol bisa membawa aksi PATCH/DELETE: data-act="PATCH /admin/..." data-confirm="..." */
function wireActions(root) {
    $$('[data-act]', root).forEach((b) => b.addEventListener('click', async () => {
        if (b.dataset.confirm && !(await confirmDelete(b.dataset.confirm))) return;
        const [method, path] = b.dataset.act.split(' ');
        b.disabled = true;
        await act(api(path, { method }));
    }));
}

/* ---------------- Bagian admin ---------------- */
const SECTION_PAGES = { ringkasan, konversi, moderasi, audit, akun, event: kelolaEvent };

export async function adminSection(ctx) {
    const section = ctx.params.section || 'ringkasan';
    const fn = SECTION_PAGES[section];
    if (!fn) throw { status: 404 };
    const page = await fn(ctx);
    return {
        title: 'Admin, ' + ADMIN_SECTIONS[section][0],
        layout: 'admin',
        html: await shell(section, page.title, page.body, page.actions),
        mount: (root) => { wireActions(root); return page.mount?.(root) || null; },
    };
}

async function ringkasan() {
    const d = await api('/admin/summary');
    const total = Math.max(1, d.mix.reduce((a, m) => a + m.n, 0));
    const colors = { kartu: 'bg-yellow', paket: 'bg-blue', ballot: 'bg-pink' };
    const body = html`
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">${d.kpi.map((k, i) => html`
            <article class="card lift p-5" data-reveal style="--i:${i}">
                <div class="flex items-center justify-between"><p class="text-sm text-ink-2">${k.label}</p><span class="grid size-9 place-items-center rounded-control bg-blue-50 text-blue-deep">${icon(k.icon, 17)}</span></div>
                <p class="mt-4 text-[32px] leading-none font-bold tracking-tight tabular-nums">${k.fmt === 'rp' ? html`<span class="text-lg font-semibold">Rp </span>` : ''}<span data-count-up="${k.value}">${angka(k.value)}</span></p>
            </article>`)}</div>
        <div class="mt-6 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
            ${barChart({ points: d.chart, title: 'Suara masuk per hari', caption: 'Jumlah suara yang dikirim pendukung ke semua event selama 14 hari terakhir.', xLabel: 'Tanggal', labelEvery: 2, peakLabel: 'Hari teramai', badge: html`<span class="badge badge-live badge-dot bg-pink-50 text-pink-deep">Live</span>`, attrs: 'data-reveal' })}
            <section class="card p-6" data-reveal="right">
                <h2 class="text-lg font-semibold">Sumber suara</h2>
                <p class="mt-1 text-sm text-ink-2">Dari produk apa suara didapat (transaksi berhasil).</p>
                <div class="mt-5 flex h-3 overflow-hidden rounded-[4px] bg-cloud">${d.mix.map((m) => html`<span class="${colors[m.type] || 'bg-navy'}" style="width:${m.n / total * 100}%"></span>`)}</div>
                <ul class="mt-5 space-y-3 text-sm">${d.mix.length ? d.mix.map((m) => html`
                    <li class="flex items-center gap-3"><span class="size-2.5 rounded-[2px] ${colors[m.type] || 'bg-navy'}"></span><span class="flex-1 capitalize">${m.type}</span>
                        <span class="text-ink-2 tabular-nums">${angka(m.n)} transaksi, ${Math.round(m.n / total * 100)}%</span><span class="w-24 text-right font-semibold tabular-nums">${angka(m.votes)} suara</span></li>`)
                    : html`<li class="text-ink-3">Belum ada transaksi.</li>`}</ul>
            </section>
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="card p-6" data-reveal><h2 class="text-lg font-semibold">Event teramai</h2>
                <ol class="mt-4 space-y-3">${d.top_events.map((e, i) => html`<li class="flex items-center gap-3 text-sm"><span class="w-5 font-semibold text-ink-3 tabular-nums">${i + 1}</span><span class="min-w-0 flex-1 truncate font-medium">${e.name}</span><span class="font-semibold tabular-nums">${angka(e.votes)}</span></li>`)}</ol>
            </section>
            <section class="card p-6" data-reveal style="--i:1">
                <div class="flex items-center justify-between"><h2 class="text-lg font-semibold">Antrean moderasi</h2><a href="/admin/moderasi" class="text-sm font-semibold text-blue-deep hover:underline">Buka</a></div>
                <ul class="mt-4 space-y-3">${d.queue.length ? d.queue.map((m) => html`<li class="rounded-control bg-cloud p-3 text-sm"><p class="text-xs text-ink-3">${m.by} untuk ${m.candidate}</p><p class="mt-0.5 line-clamp-2">“${m.message}”</p></li>`)
                    : html`<li class="text-sm text-ink-3">Tidak ada pesan menunggu.</li>`}</ul>
            </section>
            <section class="card p-6" data-reveal style="--i:2">
                <div class="flex items-center justify-between"><h2 class="text-lg font-semibold">Audit terbaru</h2><a href="/admin/audit" class="text-sm font-semibold text-blue-deep hover:underline">Semua</a></div>
                <ul class="mt-4 space-y-3 text-sm">${d.logs.map((l) => html`<li class="flex gap-3"><span class="w-11 shrink-0 text-ink-3 tabular-nums">${jam(l.created_at)}</span><span class="min-w-0"><span class="block truncate">${l.text}</span><span class="text-xs text-ink-3">${l.by || 'sistem'}</span></span></li>`)}</ul>
            </section>
        </div>`;
    return { title: 'Ringkasan <em>platform</em>', body, actions: html`<a href="/admin/konversi" class="btn btn-dark">Atur konversi</a>` };
}

async function konversi() {
    const { products } = await api('/admin/products');
    const body = html`<form id="konversi" class="card p-4 sm:p-7" data-reveal>
        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-sm">
            <thead><tr class="bg-cloud text-left text-xs text-ink-3">
                <th class="rounded-l-control px-4 py-3.5 font-medium">Produk</th><th class="px-4 py-3.5 font-medium">Jenis</th><th class="px-4 py-3.5 text-right font-medium">Harga</th>
                <th class="px-4 py-3.5 text-right font-medium">Rp / suara</th><th class="px-4 py-3.5 text-center font-medium">Suara</th><th class="px-4 py-3.5 text-center font-medium">Aktif</th>
                <th class="rounded-r-control px-4 py-3.5"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody class="divide-y divide-line">${products.map((p) => html`
                <tr class="transition-colors hover:bg-cloud/60" data-conv-row data-id="${p.id}" data-price="${p.price}">
                    <td class="px-4 py-4 text-base font-medium">${p.name}</td>
                    <td class="px-4 py-4 text-ink-2">${p.type_label}</td>
                    <td class="px-4 py-4 text-right text-ink-2 tabular-nums">${rupiah(p.price)}</td>
                    <td class="px-4 py-4 text-right text-ink-3 tabular-nums" data-conv-rate>${angka(Math.floor(p.price / Math.max(1, p.vote_reward)))}</td>
                    <td class="px-4 py-4"><div class="mx-auto flex w-fit items-center rounded-control bg-cloud">
                        <button type="button" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-line" data-conv-step="-1" aria-label="Kurangi suara ${p.name}">${icon('minus', 14)}</button>
                        <input type="number" value="${p.vote_reward}" min="2" max="1000" inputmode="numeric" data-reward class="w-12 bg-transparent text-center font-semibold tabular-nums [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none" aria-label="Suara untuk ${p.name}">
                        <button type="button" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-line" data-conv-step="1" aria-label="Tambah suara ${p.name}">${icon('plus', 14)}</button>
                    </div></td>
                    <td class="px-4 py-4 text-center"><label class="relative inline-flex cursor-pointer">
                        <input type="checkbox" data-active class="peer sr-only" ${p.is_active ? raw('checked') : ''} aria-label="Aktifkan ${p.name}">
                        <span class="h-7 w-12 rounded-full bg-line transition-colors peer-checked:bg-blue peer-focus-visible:ring-3 peer-focus-visible:ring-blue/30"></span>
                        <span class="absolute top-1 left-1 size-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                    </label></td>
                    <td class="px-4 py-4"><div class="flex justify-end gap-1">
                        <a href="/admin/konversi/${p.slug}/ubah" class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-cloud hover:text-navy" aria-label="Ubah ${p.name}">${icon('pencil', 16)}</a>
                        <button type="button" data-act="DELETE /admin/products/${p.slug}" data-confirm="Hapus produk “${p.name}”? Jika sudah ada transaksi, produk hanya dinonaktifkan." class="grid size-9 place-items-center rounded-control text-ink-2 hover:bg-pink-50 hover:text-pink-deep" aria-label="Hapus ${p.name}">${icon('trash', 16)}</button>
                    </div></td>
                </tr>`)}</tbody>
        </table></div>
        <p class="mt-5 flex items-start gap-2 text-xs text-ink-3">${icon('info', 14, 'mt-0.5')}Aturan baru berlaku untuk transaksi berikutnya. Setiap perubahan tercatat di audit log. Minimal 2 suara per produk.</p>
    </form>`;
    return {
        title: 'Aturan <em>konversi</em> suara',
        body,
        actions: html`<a href="/admin/konversi/baru" class="btn btn-outline btn-lg">${icon('plus', 16)}Tambah produk</a><button type="submit" form="konversi" class="btn btn-dark btn-lg">Simpan perubahan</button>`,
        mount(root) {
            $$('[data-conv-row]', root).forEach((row) => {
                const input = $('[data-reward]', row);
                const rate = $('[data-conv-rate]', row);
                const sync = () => {
                    input.value = Math.min(1000, Math.max(2, Math.round(Number(input.value) || 2)));
                    rate.textContent = angka(Math.floor(Number(row.dataset.price) / Number(input.value)));
                    replay(input, 'bump');
                };
                $$('[data-conv-step]', row).forEach((b) => b.addEventListener('click', () => { input.value = Number(input.value) + Number(b.dataset.convStep); sync(); }));
                input.addEventListener('change', sync);
            });
            const form = $('#konversi', root);
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const body = { products: {} };
                $$('[data-conv-row]', form).forEach((row) => { body.products[row.dataset.id] = { vote_reward: Number($('[data-reward]', row).value), is_active: $('[data-active]', row).checked }; });
                busy(form, () => act(api('/admin/products', { method: 'PUT', body })), 'Menyimpan…');
            });
        },
    };
}

async function moderasi({ query }) {
    const filter = ['tampil', 'tersembunyi'].includes(query.get('filter')) ? query.get('filter') : 'semua';
    const page = Number(query.get('page')) || 1;
    const [d, c] = await Promise.all([api('/admin/moderation', { query: { filter, page } }), api('/admin/counts')]);
    const body = html`<section class="card p-4 sm:p-6">
        <div class="flex items-center justify-between gap-3 px-1"><h2 class="text-lg font-semibold">Pesan dukungan</h2>${c.pending ? html`<span class="badge badge-dot bg-yellow-50 text-navy">${c.pending} baru 24 jam</span>` : ''}</div>
        <ul class="mt-4 space-y-3">${d.data.length ? d.data.map((m, i) => html`
            <li class="${cls('flex items-center gap-4 rounded-card p-4 transition-colors', m.is_hidden ? 'bg-white ring-1 ring-line' : 'bg-cloud')}" data-reveal style="--i:${i % 4}">
                ${avatar({ name: m.by || 'Pendukung', photo: m.avatar, size: 40 })}
                <div class="min-w-0 flex-1">
                    <p class="text-xs"><span class="font-semibold">${m.by}</span> <span class="text-ink-3">untuk ${m.candidate}, ${m.amount} suara, ${sejak(m.created_at)}</span>
                        ${m.risky && !m.is_hidden ? html`<span class="ml-1 font-semibold text-danger">Perlu dicek</span>` : ''}</p>
                    <p class="${cls('mt-1 text-[15px]', { 'text-ink-3 line-through': m.is_hidden })}">“${m.message}”</p>
                </div>
                ${m.is_hidden
                    ? html`<button type="button" class="btn btn-outline btn-sm" data-act="PATCH /admin/votes/${m.id}/toggle">${icon('eye-off', 14)}Tampilkan</button>`
                    : html`<button type="button" class="grid size-10 place-items-center rounded-control border border-line bg-white text-ink-2 transition hover:border-danger hover:text-danger" data-act="PATCH /admin/votes/${m.id}/toggle" aria-label="Sembunyikan pesan dari ${m.by}" title="Sembunyikan">${icon('x', 16)}</button>`}
            </li>`) : html`<li class="rounded-card bg-cloud p-8 text-center text-sm text-ink-3">Tidak ada pesan di filter ini.</li>`}</ul>
        <div class="mt-6">${pagination(d.meta, (p) => `/admin/moderasi?filter=${filter}&page=${p}`)}</div>
    </section>`;
    const actions = html`<nav class="inline-flex gap-1 rounded-control border border-line bg-white p-1" aria-label="Saring pesan">
        ${Object.entries({ semua: 'Semua', tampil: 'Tampil', tersembunyi: 'Tersembunyi' }).map(([k, l]) => html`<a href="/admin/moderasi?filter=${k}" class="${cls('tab', { 'bg-navy !text-white': filter === k })}" ${filter === k ? raw('aria-current="page"') : ''}>${l}</a>`)}</nav>`;
    return { title: 'Moderasi <em>pesan</em>', body, actions };
}

async function audit({ query }) {
    const aksi = query.get('aksi') || '';
    const page = Number(query.get('page')) || 1;
    const d = await api('/admin/audit', { query: { aksi, page } });
    const body = html`
        <div class="flex flex-wrap gap-2" role="list" aria-label="Saring jenis aksi">
            <a href="/admin/audit" class="${cls('chip-filter', { 'is-on': !aksi })}">Semua</a>
            ${d.actions.map((a) => html`<a href="/admin/audit?aksi=${a.key}" class="${cls('chip-filter', { 'is-on': aksi === a.key })}">${a.label}</a>`)}
        </div>
        <section class="card mt-6 overflow-hidden" data-reveal>
            <div class="overflow-x-auto"><table class="w-full min-w-[720px] text-sm">
                <thead><tr class="border-b border-line bg-cloud text-left text-xs text-ink-3"><th class="px-5 py-3.5 font-medium">Waktu</th><th class="px-5 py-3.5 font-medium">Aksi</th><th class="px-5 py-3.5 font-medium">Keterangan</th><th class="px-5 py-3.5 font-medium">Oleh</th></tr></thead>
                <tbody class="divide-y divide-line">${d.data.length ? d.data.map((l) => html`
                    <tr class="transition-colors hover:bg-cloud/60">
                        <td class="px-5 py-3.5 whitespace-nowrap text-ink-2 tabular-nums">${new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(l.created_at))}</td>
                        <td class="px-5 py-3.5"><span class="rounded-[4px] px-2 py-1 font-mono text-[11px] ${l.tone}">${l.action}</span></td>
                        <td class="px-5 py-3.5">${l.text}</td><td class="px-5 py-3.5 text-ink-2">${l.by || 'sistem'}</td>
                    </tr>`) : html`<tr><td colspan="4" class="px-5 py-10 text-center text-ink-3">Belum ada catatan.</td></tr>`}</tbody>
            </table></div>
            <div class="border-t border-line p-4">${pagination(d.meta, (p) => `/admin/audit?${aksi ? 'aksi=' + aksi + '&' : ''}page=${p}`)}</div>
        </section>`;
    return { title: 'Audit <em>log</em>', body };
}

const userRow = (u) => html`<li class="flex items-center gap-3 py-3.5 text-sm">
    ${avatar({ name: u.name, size: 36 })}
    <div class="min-w-0 flex-1">
        <p class="truncate font-medium">${u.name}
            ${u.is_blocked ? html`<span class="badge ml-1 bg-pink-50 text-pink-deep">Dibekukan</span>` : ''}
            ${u.role !== 'user' ? html`<span class="badge ml-1 bg-blue-50 text-blue-deep">${u.role[0].toUpperCase() + u.role.slice(1)}</span>` : ''}</p>
        <p class="text-xs text-ink-3 tabular-nums">${u.msisdn_masked}, ${angka(u.votes_given)} suara diberikan</p>
    </div>
    ${u.id !== auth.user?.id ? html`<button type="button" data-act="PATCH /admin/users/${u.id}/toggle-block" class="${cls('btn btn-sm', u.is_blocked ? 'btn-outline' : 'btn-dark')}">${u.is_blocked ? 'Pulihkan' : 'Bekukan'}</button>` : ''}
</li>`;

async function akun({ query }) {
    const term = (query.get('q') || '').trim();
    const d = await api('/admin/accounts', { query: { q: term } });
    const body = html`<div class="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
        <section class="card p-6" data-reveal>
            <div class="flex items-center justify-between gap-3"><h2 class="text-lg font-semibold">Pola tidak wajar &amp; akun beku</h2><span class="badge badge-dot bg-pink-50 text-pink-deep">${d.flagged.length} akun</span></div>
            <p class="mt-1 text-sm text-ink-2">Ditandai otomatis bila lebih dari 3 vote dalam 1 menit.</p>
            <ul class="mt-5 divide-y divide-line">${d.flagged.length ? d.flagged.map(userRow)
                : html`<li class="flex items-center gap-3 rounded-card bg-success-50 p-4 text-sm text-success">${icon('shield', 18)}Tidak ada pola mencurigakan saat ini.</li>`}</ul>
        </section>
        <section class="card p-6" data-reveal="right">
            <h2 class="text-lg font-semibold">Cari pengguna</h2>
            <form class="mt-4 flex gap-2" role="search" data-user-search>
                <label for="q" class="sr-only">Nama atau nomor</label>
                <input id="q" name="q" value="${term}" class="input flex-1" placeholder="Nama atau nomor HP" autocomplete="off">
                <button type="submit" class="btn btn-dark" aria-label="Cari">${icon('search', 16)}</button>
            </form>
            <ul class="mt-4 divide-y divide-line">${term ? (d.users.length ? d.users.map(userRow) : html`<li class="py-4 text-sm text-ink-3">Tidak ada yang cocok dengan “${term}”.</li>`) : ''}</ul>
        </section>
    </div>`;
    return {
        title: 'Akun <em>ditandai</em>',
        body,
        mount(root) {
            $('[data-user-search]', root).addEventListener('submit', (e) => { e.preventDefault(); go('/admin/akun?q=' + encodeURIComponent(e.target.q.value.trim())); });
        },
    };
}

async function kelolaEvent() {
    const { events } = await api('/admin/events');
    const body = html`<div class="grid gap-4 md:grid-cols-2">${events.map((e, i) => html`
        <article class="card lift flex flex-col p-6" data-reveal style="--i:${i % 2}">
            <div class="flex items-start justify-between gap-3">${statusBadge(e)}<span class="${cls('badge', e.is_published ? 'bg-success-50 text-success' : 'bg-cloud text-ink-2')}">${e.is_published ? 'Tayang' : 'Disembunyikan'}</span></div>
            <h2 class="mt-4 text-xl font-semibold">${e.name}</h2>
            <p class="mt-1 text-sm text-ink-2">${e.organizer}, ${e.location}</p>
            <dl class="mt-5 grid grid-cols-3 gap-3 rounded-control bg-cloud p-3 text-sm">
                <div><dt class="text-xs text-ink-3">Periode</dt><dd class="mt-0.5 font-medium">${periode(e.start_at, e.end_at)}</dd></div>
                <div><dt class="text-xs text-ink-3">Kandidat</dt><dd class="mt-0.5 font-medium tabular-nums">${e.candidates_count}</dd></div>
                <div><dt class="text-xs text-ink-3">Panitia</dt><dd class="mt-0.5 truncate font-medium">${e.owner_name || '-'}</dd></div>
            </dl>
            <div class="mt-6 flex flex-wrap gap-2">
                <button type="button" data-act="PATCH /admin/events/${e.slug}/toggle" class="${cls('btn btn-sm', e.is_published ? 'btn-dark' : 'btn-primary')}">${e.is_published ? 'Sembunyikan' : 'Tayangkan'}</button>
                <a href="/admin/event/${e.slug}/ubah" class="btn btn-sm btn-outline">${icon('pencil', 14)}Ubah</a>
                <button type="button" data-act="DELETE /admin/events/${e.slug}" data-confirm="Hapus event “${e.name}”? Semua kandidat dan suaranya ikut terhapus." class="btn btn-sm btn-ghost ml-auto text-pink-deep hover:bg-pink-50">${icon('trash', 14)}Hapus</button>
            </div>
        </article>`)}</div>`;
    return { title: 'Kelola <em>event</em>', body, actions: html`<a href="/admin/event/baru" class="btn btn-dark btn-lg">${icon('plus', 16)}Buat event</a>` };
}

/* ---------------- Form produk & event ---------------- */
const field = ({ name, label, value = '', type = 'text', hint = '', extra = '', attrs = '' }) => html`<div class="${extra}" data-field-wrap>
    <label class="label" for="${name}">${label}</label>
    <input id="${name}" name="${name}" type="${type}" value="${value ?? ''}" class="input" ${raw(attrs)}>
    ${hint ? html`<p class="mt-1.5 text-xs text-ink-3">${hint}</p>` : ''}
</div>`;

function formPage({ section, title, formId, isNew, inner, submit, backHref }) {
    return {
        title: 'Admin, ' + (isNew ? 'baru' : 'ubah'),
        layout: 'admin',
        html: null,
        async build() {
            return shell(section, title, html`<form id="${formId}" class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-7" data-reveal>${inner}</form>`,
                html`<a href="${backHref}" class="btn btn-ghost btn-lg">Batal</a><button type="submit" form="${formId}" class="btn btn-dark btn-lg">${isNew ? 'Simpan' : 'Simpan perubahan'}</button>`);
        },
        mount(root) {
            const form = $('#' + formId, root);
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                busy(form, async () => {
                    try { const res = await submit(formData(form)); flash(res.message); go(backHref); } catch (err) { showErrors(form, err); }
                }, 'Menyimpan…');
            });
        },
    };
}

export async function productForm({ params }) {
    const isNew = !params.slug;
    const { products, types } = await api('/admin/products');
    const p = isNew ? { type: 'paket', vote_reward: 2, is_active: true, features: [], sort: 0 } : products.find((x) => x.slug === params.slug);
    if (!p) throw { status: 404 };
    const inner = html`
        ${field({ name: 'name', label: 'Nama produk', value: p.name, extra: 'sm:col-span-2', attrs: 'placeholder="Paket Data 25 GB"' })}
        <div><label class="label" for="type">Jenis</label><select id="type" name="type" class="input">${types.map((t) => html`<option value="${t.key}" ${t.key === p.type ? raw('selected') : ''}>${t.label}</option>`)}</select></div>
        ${field({ name: 'price', label: 'Harga (Rp)', type: 'number', value: p.price, attrs: 'placeholder="50000"' })}
        ${field({ name: 'vote_reward', label: 'Suara didapat', type: 'number', value: p.vote_reward, hint: 'Minimal 2 suara.' })}
        ${field({ name: 'quota_label', label: 'Kuota (opsional)', value: p.quota_label, attrs: 'placeholder="25 GB"' })}
        ${field({ name: 'validity_days', label: 'Masa aktif, hari (opsional)', type: 'number', value: p.validity_days, attrs: 'placeholder="30"' })}
        ${field({ name: 'sort', label: 'Urutan tampil', type: 'number', value: p.sort, hint: 'Angka kecil tampil lebih dulu.' })}
        <div class="sm:col-span-2"><label class="label" for="features">Keunggulan (satu per baris)</label><textarea id="features" name="features" rows="3" class="input py-3" placeholder="Kuota utama 24 jam">${(p.features || []).join('\n')}</textarea></div>
        <div class="flex flex-wrap gap-6 sm:col-span-2">${[['is_active', 'Aktif dan bisa dibeli'], ['is_featured', 'Tandai sebagai unggulan']].map(([f, l]) => html`
            <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium"><input type="checkbox" name="${f}" value="1" class="size-5 rounded-[4px] accent-blue" ${p[f] ? raw('checked') : ''}>${l}</label>`)}</div>`;
    const page = formPage({
        section: 'konversi', title: isNew ? 'Tambah <em>produk</em>' : 'Ubah <em>produk</em>', formId: 'produk', isNew, inner, backHref: '/admin/konversi',
        submit: (body) => api(isNew ? '/admin/products' : '/admin/products/' + p.slug, { method: isNew ? 'POST' : 'PUT', body }),
    });
    page.html = await page.build();
    return page;
}

export async function eventForm({ params }) {
    const isNew = !params.slug;
    const { events, owners } = await api('/admin/events');
    const now = new Date(); now.setMinutes(0, 0, 0);
    const e = isNew ? { theme: 'blue', is_published: true, start_at: now.toISOString(), end_at: new Date(+now + 14 * 864e5).toISOString() } : events.find((x) => x.slug === params.slug);
    if (!e) throw { status: 404 };
    const inner = html`
        ${field({ name: 'name', label: 'Nama event', value: e.name, extra: 'sm:col-span-2', attrs: 'placeholder="Pemilihan Duta Kampus 2027"' })}
        ${field({ name: 'organizer', label: 'Penyelenggara', value: e.organizer, attrs: 'placeholder="BEM Universitas"' })}
        ${field({ name: 'location', label: 'Lokasi', value: e.location, attrs: 'placeholder="Bandung"' })}
        ${field({ name: 'start_at', label: 'Voting dibuka', type: 'datetime-local', value: toLocalInput(e.start_at) })}
        ${field({ name: 'end_at', label: 'Voting ditutup', type: 'datetime-local', value: toLocalInput(e.end_at) })}
        ${field({ name: 'announced_at', label: 'Pengumuman (opsional)', type: 'datetime-local', value: toLocalInput(e.announced_at) })}
        <div><label class="label" for="owner_id">Panitia pengelola</label>
            <select id="owner_id" name="owner_id" class="input"><option value="">Belum ditentukan</option>${owners.map((o) => html`<option value="${o.id}" ${o.id === e.owner_id ? raw('selected') : ''}>${o.name}</option>`)}</select></div>
        ${[['description', 'Deskripsi', 4], ['rules', 'Aturan main (opsional)', 3]].map(([f, l, rows]) => html`
            <div class="sm:col-span-2"><label class="label" for="${f}">${l}</label><textarea id="${f}" name="${f}" rows="${rows}" class="input py-3">${e[f] || ''}</textarea></div>`)}
        <fieldset class="sm:col-span-2"><legend class="label">Warna banner</legend>
            <div class="flex gap-3">${[['blue', 'bg-blue'], ['pink', 'bg-pink'], ['navy', 'bg-navy']].map(([k, c]) => html`
                <label class="cursor-pointer"><input type="radio" name="theme" value="${k}" class="peer sr-only" ${e.theme === k ? raw('checked') : ''}>
                    <span class="block h-10 w-16 rounded-control ${c} ring-offset-2 peer-checked:ring-3 peer-checked:ring-blue peer-focus-visible:ring-3 peer-focus-visible:ring-blue/40"></span><span class="sr-only">${k}</span></label>`)}</div>
        </fieldset>
        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium sm:col-span-2"><input type="checkbox" name="is_published" value="1" class="size-5 rounded-[4px] accent-blue" ${e.is_published ? raw('checked') : ''}>Tayangkan ke publik</label>`;
    const page = formPage({
        section: 'event', title: isNew ? 'Buat <em>event</em>' : 'Ubah <em>event</em>', formId: 'event', isNew, inner, backHref: '/admin/event',
        submit: (body) => api(isNew ? '/admin/events' : '/admin/events/' + e.slug, { method: isNew ? 'POST' : 'PUT', body: { ...body, owner_id: body.owner_id || null, announced_at: body.announced_at || null } }),
    });
    page.html = await page.build();
    return page;
}
