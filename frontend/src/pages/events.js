import { html, raw, cls } from '../lib/html.js';
import { api, auth } from '../lib/api.js';
import { angka, angkaRingkas, periode, sejak, statusEvent, tglPanjang, tglPanjangJam } from '../lib/format.js';
import { $, $$, replay, motionOk } from '../lib/ui.js';
import { go } from '../lib/nav.js';
import { icon, img, eventBanner, eventCard, statusBadge, candidateCard, candidatePhoto, supporterAvatar, pagination } from '../components.js';

/* ---------------- Daftar event ---------------- */
export async function eventsIndex({ query }) {
    const status = ['buka', 'segera', 'selesai'].includes(query.get('status')) ? query.get('status') : 'semua';
    const q = (query.get('q') || '').trim();
    const page = Number(query.get('page')) || 1;
    const res = await api('/events', { query: { status: status === 'semua' ? null : status, q, page } });
    const link = (over) => {
        const p = new URLSearchParams({ ...(status !== 'semua' ? { status } : {}), ...(q ? { q } : {}), ...over });
        [...p.entries()].forEach(([k, v]) => { if (v === '' || v === null || v === 'null') p.delete(k); });
        const s = p.toString();
        return '/event' + (s ? '?' + s : '');
    };

    const out = html`<section class="container-page pt-12 sm:pt-16">
        <p class="eyebrow">Event voting</p>
        <h1 class="h-section mt-3">Pilih <em>arena</em> favoritmu</h1>
        <p class="lead mt-3 max-w-2xl">Pilih arena, kenali kandidatnya, lalu kirim dukunganmu sebelum voting ditutup.</p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="tabs self-start overflow-x-auto" aria-label="Filter status">
                ${Object.entries({ semua: 'Semua', buka: 'Buka', segera: 'Segera', selesai: 'Selesai' }).map(([k, l]) => html`
                    <a href="${link({ status: k === 'semua' ? '' : k, page: '' })}" class="tab" ${status === k ? raw('aria-current="page"') : ''}>${l}</a>`)}
            </nav>
            <form role="search" class="relative sm:w-80" data-search>
                <label for="q" class="sr-only">Cari event</label>
                ${icon('search', 18, 'pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-3')}
                <input id="q" name="q" type="search" value="${q}" placeholder="Cari event, penyelenggara, kota" class="input pl-11" maxlength="60">
            </form>
        </div>
        ${!res.data.length
            ? html`<div class="card mt-10 p-10 text-center">
                <p class="text-lg font-semibold">Belum ada event yang cocok.</p>
                <p class="mt-2 text-sm text-ink-2">Coba kata kunci lain atau lihat semua event.</p>
                <a href="/event" class="btn btn-dark mt-6">Lihat semua event</a></div>`
            : html`<h2 class="sr-only">Daftar event</h2>
                <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">${res.data.map((e) => eventCard(e))}</div>
                <div class="mt-10">${pagination(res.meta, (p) => link({ page: p }))}</div>`}
    </section>`;

    return {
        title: 'Event Voting',
        html: out,
        mount(root) {
            $('[data-search]', root).addEventListener('submit', (e) => {
                e.preventDefault();
                go(link({ q: e.target.q.value.trim(), page: '' }));
            });
        },
    };
}

/* ---------------- Detail event (Info / Arena / Klasemen) ---------------- */
const feedItem = (v, i) => html`<article class="enter mt-3 rounded-card bg-cloud p-3" style="--i:${i}">
    <div class="flex items-start gap-3">
        ${supporterAvatar(v.supporter, 32)}
        <div class="min-w-0 flex-1 text-[13px]">
            <p><span class="font-semibold">${v.supporter.name}</span> <span class="text-ink-3">mendukung</span> <span class="font-semibold">${v.candidate?.name}</span></p>
            <span class="vote-chip mt-1.5">${icon('ballot', 13)}+${v.amount}</span>
            ${v.message ? html`<p class="mt-2 text-ink-2">“${v.message}”</p>` : ''}
            <p class="mt-1.5 text-xs text-ink-3">${sejak(v.created_at)}</p>
        </div>
    </div>
</article>`;

const rulesOf = (e) => String(e.rules || '').split(/\r?\n/).map((r) => r.trim()).filter(Boolean);

export async function eventShow({ params, query }) {
    const kategori = query.get('kategori');
    const tab = ['info', 'arena', 'klasemen'].includes(query.get('tab')) ? query.get('tab') : 'arena';
    const d = await api('/events/' + params.slug, { query: { kategori } });
    const e = d.event;
    const status = statusEvent(e);
    const active = d.categories.find((c) => c.id === d.active_category);
    const candidates = d.candidates;
    const total = Math.max(1, candidates.reduce((a, c) => a + c.votes, 0));
    const tabUrl = (t, cat = active?.id) => {
        const p = new URLSearchParams();
        if (cat) p.set('kategori', cat);
        if (t !== 'arena') p.set('tab', t);
        return '/event/' + e.slug + (p.toString() ? '?' + p : '');
    };
    const rules = rulesOf(e);

    const header = html`<div class="relative overflow-hidden rounded-card">
        ${eventBanner(e, { fill: true })}
        <div class="relative grid min-h-[300px] gap-6 bg-gradient-to-r from-navy/45 via-navy/15 to-transparent p-6 text-white sm:p-10 lg:grid-cols-[1fr_auto] lg:items-end">
            <div class="max-w-2xl">
                ${statusBadge(e)}
                <h1 class="mt-4 text-4xl leading-[1.05] font-semibold tracking-[-0.03em] sm:text-5xl">${e.name}</h1>
                <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-white">
                    <li class="flex items-center gap-1.5">${icon('users', 16)}${e.organizer}</li>
                    <li class="flex items-center gap-1.5">${icon('pin', 16)}${e.location}</li>
                    <li class="flex items-center gap-1.5">${icon('calendar', 16)}${periode(e.start_at, e.end_at)}</li>
                </ul>
            </div>
            ${status !== 'selesai'
                ? html`<div class="rounded-card bg-navy/90 p-4 backdrop-blur" data-countdown="${Math.floor(new Date(status === 'buka' ? e.end_at : e.start_at) / 1000)}">
                    <p class="flex items-center gap-2 text-sm font-medium">${icon('clock', 16, 'text-yellow')}${status === 'buka' ? 'Voting berakhir dalam' : 'Voting dibuka dalam'}</p>
                    <div class="mt-3 flex items-center gap-2 text-center" role="timer" aria-live="off">
                        ${Object.entries({ d: 'Hari', h: 'Jam', m: 'Menit', s: 'Detik' }).map(([k, l]) => html`<div class="w-16 overflow-hidden rounded-control bg-navy-700 py-2"><span class="${cls('block text-2xl font-bold tabular-nums', { 'text-yellow': k === 's' })}" data-${raw(k)}>--</span><span class="text-[11px]">${l}</span></div>`)}
                    </div>
                </div>`
                : html`<div class="rounded-card bg-navy/90 p-4 text-sm"><p class="font-semibold">Voting sudah ditutup</p>
                    <p class="mt-1 text-white/80">${e.announced_at ? 'Hasil diumumkan ' + tglPanjang(e.announced_at) : 'Hasil final sedang dihitung.'}</p></div>`}
        </div>
    </div>
    <div class="mt-8 flex flex-col gap-4 border-b border-line sm:flex-row sm:items-end sm:justify-between">
        <nav class="-mb-px flex gap-6" aria-label="Bagian event">
            ${Object.entries({ info: 'Info', arena: 'Arena', klasemen: 'Klasemen' }).map(([t, l]) => html`
                <a href="${tabUrl(t)}" ${tab === t ? raw('aria-current="page"') : ''} class="${cls('border-b-2 pb-3 text-sm font-semibold', tab === t ? 'border-blue text-navy' : 'border-transparent text-ink-3 hover:text-navy')}">${l}</a>`)}
        </nav>
        <button type="button" class="btn btn-outline btn-sm mb-3 self-start" data-share data-title="${e.name} di by.vote" data-url="${location.origin}/event/${e.slug}">${icon('share', 15)}Bagikan</button>
    </div>`;

    let body;
    if (tab === 'info') {
        body = html`<div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            <div class="card p-6 sm:p-8">
                <h2 class="text-xl font-semibold">Tentang event</h2>
                <p class="mt-3 leading-relaxed text-ink-2">${e.description}</p>
                <h2 class="mt-8 text-xl font-semibold">Aturan</h2>
                <ul class="mt-3 space-y-2.5 text-ink-2">${rules.map((r) => html`<li class="flex gap-2.5">${icon('check', 18, 'mt-0.5 text-success')}${r}</li>`)}</ul>
            </div>
            <dl class="card grid gap-5 p-6 text-sm sm:p-8">
                <div><dt class="text-ink-3">Penyelenggara</dt><dd class="mt-1 font-semibold">${e.organizer}</dd></div>
                <div><dt class="text-ink-3">Lokasi</dt><dd class="mt-1 font-semibold">${e.location}</dd></div>
                <div><dt class="text-ink-3">Periode voting</dt><dd class="mt-1 font-semibold">${tglPanjangJam(e.start_at)} – ${tglPanjangJam(e.end_at)} WIB</dd></div>
                <div><dt class="text-ink-3">Kategori</dt><dd class="mt-1 font-semibold">${d.categories.map((c) => c.name).join(', ')}</dd></div>
            </dl>
        </div>`;
    } else {
        body = html`
        <nav class="mt-6 flex gap-3 overflow-x-auto pb-1" aria-label="Kategori">
            ${d.categories.map((c) => {
                const on = active?.id === c.id;
                return html`<a href="${tabUrl(tab, c.id)}" ${on ? raw('aria-current="page"') : ''} class="${cls('shrink-0 rounded-card border px-4 py-3 text-left', on ? 'border-navy bg-navy text-white' : 'border-line bg-white hover:border-navy/30')}">
                    <span class="block text-sm font-semibold">${c.name}</span>
                    <span class="${cls('block text-xs', on ? 'text-white/75' : 'text-ink-3')}">${c.candidates_count} kandidat, ${angkaRingkas(c.votes_total)} suara</span>
                </a>`;
            })}
        </nav>
        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
            <div>
                ${tab === 'klasemen'
                    ? html`<div class="card overflow-hidden">
                        <div class="flex items-center justify-between border-b border-line px-5 py-4">
                            <h2 class="font-semibold">Klasemen ${active?.name}</h2>
                            <p class="text-sm text-ink-3"><span class="font-semibold text-navy tabular-nums" data-total-votes>${angka(candidates.reduce((a, c) => a + c.votes, 0))}</span> suara</p>
                        </div>
                        <ol data-rank-list>${candidates.map((c, i) => {
                            const pct = Math.round(c.votes / total * 100);
                            return html`<li class="flex items-center gap-4 border-b border-line px-5 py-4 last:border-0" data-candidate="${c.id}">
                                <span class="${cls('grid size-9 shrink-0 place-items-center rounded-control text-sm font-bold', i === 0 ? 'bg-yellow' : 'bg-cloud')}" data-rank>${i + 1}</span>
                                <span class="size-12 shrink-0 overflow-hidden rounded-control bg-cloud">${candidatePhoto(c, { thumb: true, extra: 'text-sm' })}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <a href="/event/${e.slug}/kandidat/${c.id}" class="truncate font-semibold hover:text-blue-deep">${c.name}</a>
                                        <span class="text-sm font-semibold tabular-nums" data-votes>${angka(c.votes)} suara</span>
                                    </div>
                                    <div class="mt-1.5 flex items-center gap-3">
                                        <div class="progress"><span data-bar style="width: ${pct}%" class="${cls({ '!bg-yellow': i === 0 })}"></span></div>
                                        <span class="w-10 text-right text-xs text-ink-3 tabular-nums" data-pct>${pct}%</span>
                                    </div>
                                </div>
                            </li>`;
                        })}</ol>
                    </div>`
                    : html`<h2 class="sr-only">Kandidat ${active?.name}</h2>
                        <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-3">
                            ${candidates.map((c, i) => html`<div data-reveal style="--i:${i % 3}">${candidateCard(c, e, { rank: i + 1, total, eager: i < 2 })}</div>`)}
                        </div>`}
                ${rules.length ? html`<details class="card mt-6 p-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold [&::-webkit-details-marker]:hidden">Aturan event: ${rules[0]}${icon('chevron-down', 18)}</summary>
                    <ul class="mt-3 space-y-2 text-sm text-ink-2">${rules.map((r) => html`<li>• ${r}</li>`)}</ul>
                </details>` : ''}
            </div>
            <aside class="space-y-5">
                <div data-ticker>${ticker(d.feed)}</div>
                <section class="card p-5" aria-labelledby="feed-title">
                    <div class="flex items-center justify-between"><h2 id="feed-title" class="text-lg font-semibold">Feed dukungan</h2>${status === 'buka' ? html`<span class="badge badge-live badge-dot">LIVE</span>` : ''}</div>
                    <div data-feed>${d.feed.length ? d.feed.map(feedItem) : html`<p class="mt-3 text-sm text-ink-3">Belum ada dukungan. Jadilah yang pertama!</p>`}</div>
                </section>
                <section class="card p-5" aria-labelledby="top-title">
                    <h2 id="top-title" class="text-lg font-semibold">Top 10 pendukung</h2>
                    <ol class="mt-3 space-y-1">${d.top_supporters.length ? d.top_supporters.map((s, i) => html`
                        <li class="${cls('flex items-center gap-3 rounded-control px-2 py-2', { 'bg-yellow-50': i === 0 })}">
                            <span class="w-5 text-sm font-semibold text-ink-3 tabular-nums">${String(i + 1).padStart(2, '0')}</span>
                            ${supporterAvatar(s, 32)}
                            <div class="min-w-0 flex-1 text-[13px]"><p class="truncate font-semibold">${s.name}</p><p class="text-ink-3">${s.times} kali dukung</p></div>
                            <span class="text-sm font-bold tabular-nums">${angka(s.total)}</span>
                        </li>`) : html`<li class="text-sm text-ink-3">Belum ada pendukung.</li>`}</ol>
                </section>
            </aside>
        </div>`;
    }

    return {
        title: e.name,
        html: html`<section class="container-page pt-6">${header}${body}</section>`,
        mount(root) {
            // Buka dialog vote otomatis setelah kembali dari checkout (Flow B).
            const auto = query.get('vote');
            if (auto && auth.user) $(`[data-vote-open][data-id="${CSS.escape(auto)}"]`, root)?.click();
            if (tab === 'info' || status !== 'buka' || !active) return null;
            return livePoll(root, e.slug, active.id);
        },
    };
}

function ticker(feed) {
    if (!feed.length) return '';
    return html`<div class="flex items-center gap-3 overflow-hidden rounded-card bg-navy py-2 pr-0 pl-2 text-xs text-white" aria-hidden="true">
        <span class="badge badge-live badge-dot shrink-0">Vote masuk</span>
        <div class="ticker relative flex-1 overflow-hidden"><div class="ticker-track flex w-max gap-6 whitespace-nowrap">
            ${[1, 2].map(() => feed.map((v) => html`<span><b class="text-yellow">+${v.amount}</b> untuk ${v.candidate?.name}</span>`))}
        </div></div>
    </div>`;
}

/** Polling klasemen + feed tiap 10 detik (hanya saat tab terlihat). */
function livePoll(root, slug, kategori) {
    let lastFeed = null;
    const refresh = async () => {
        if (document.hidden) return;
        let data;
        try { data = await api(`/events/${slug}/live`, { query: { kategori } }); } catch (_) { return; }
        const total = Math.max(1, data.total);
        data.candidates.forEach((c) => {
            const pct = Math.round(c.votes / total * 100);
            $$(`[data-candidate="${c.id}"]`, root).forEach((card) => {
                const v = $('[data-votes]', card);
                const label = `${angka(c.votes)} suara`;
                if (v && v.textContent.trim() !== label) { v.textContent = label; replay(v, 'bump'); replay(card, 'flash'); }
                const p = $('[data-pct]', card); if (p) p.textContent = `${pct}%`;
                const b = $('[data-bar]', card); if (b) b.style.width = `${pct}%`;
            });
        });
        $$('[data-rank-list]', root).forEach((list) => {
            const order = [...data.candidates].sort((a, b) => b.votes - a.votes).map((c) => String(c.id));
            const items = [...list.children];
            const first = new Map(items.map((el) => [el, el.getBoundingClientRect().top]));
            items.sort((a, b) => order.indexOf(a.dataset.candidate) - order.indexOf(b.dataset.candidate)).forEach((el, i) => {
                list.appendChild(el);
                const r = $('[data-rank]', el); if (r) r.textContent = i + 1;
            });
            if (!motionOk) return;
            items.forEach((el) => {
                const dy = first.get(el) - el.getBoundingClientRect().top;
                if (dy) el.animate([{ transform: `translateY(${dy}px)` }, { transform: 'none' }], { duration: 500, easing: 'cubic-bezier(.2,.8,.2,1)' });
            });
        });
        const t = $('[data-total-votes]', root);
        if (t && t.textContent !== angka(data.total)) { t.textContent = angka(data.total); replay(t, 'bump'); }
        const key = data.feed.map((f) => f.id).join(',');
        if (lastFeed !== null && key !== lastFeed) {
            const f = $('[data-feed]', root); if (f) f.innerHTML = String(html`${data.feed.map(feedItem)}`);
            const tk = $('[data-ticker]', root); if (tk) tk.innerHTML = String(ticker(data.feed));
        }
        lastFeed = key;
    };
    refresh();
    const t = setInterval(refresh, 10000);
    return () => clearInterval(t);
}

/* ---------------- Profil kandidat ---------------- */
export async function candidateShow({ params }) {
    const d = await api(`/events/${params.slug}/candidates/${params.id}`);
    const { event: e, candidate: c, rank } = d;
    const open = statusEvent(e) === 'buka';
    const pct = Math.round(c.votes / Math.max(1, d.category_total) * 100);

    const out = html`<section class="container-page pt-8">
        <a href="/event/${e.slug}?kategori=${c.category_id}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-ink-2 hover:text-navy">${icon('chevron-left', 16)}${e.name}, ${c.category_name}</a>
        <div class="mt-4 grid gap-6 lg:grid-cols-[400px_1fr]">
            <div class="card overflow-hidden"><div class="aspect-[4/5] bg-cloud">${candidatePhoto(c, { eager: true })}</div></div>
            <div>
                <div class="card p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge bg-navy text-white">No. ${String(c.number).padStart(2, '0')}</span>
                        <span class="badge bg-yellow-50 text-[#8a6d00]">${icon('trophy', 13)}Peringkat ${rank}</span>
                        ${statusBadge(e)}
                    </div>
                    <h1 class="mt-4 text-4xl font-semibold tracking-[-0.03em]">${c.name}</h1>
                    <p class="mt-1 text-ink-2">${c.origin}, ${c.category_name}</p>
                    <p class="mt-5 leading-relaxed text-ink-2">${c.bio}</p>
                    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div class="rounded-card bg-cloud p-4"><p class="text-xs text-ink-3">Total suara</p><p class="mt-1 text-2xl font-bold tabular-nums">${angka(c.votes)}</p></div>
                        <div class="rounded-card bg-cloud p-4"><p class="text-xs text-ink-3">Porsi kategori</p><p class="mt-1 text-2xl font-bold tabular-nums">${pct}%</p></div>
                        <div class="col-span-2 rounded-card bg-cloud p-4 sm:col-span-1"><p class="text-xs text-ink-3">Peringkat</p><p class="mt-1 text-2xl font-bold">#${rank}</p></div>
                    </div>
                    <div class="sticky bottom-20 z-10 mt-6 flex gap-3 lg:static">
                        ${open
                            ? auth.user
                                ? html`<button type="button" class="btn btn-blue btn-lg flex-1" data-vote-open data-id="${c.id}" data-name="${c.name}">Vote ${c.name}</button>`
                                : html`<a href="/masuk?ke=${encodeURIComponent(location.pathname)}" class="btn btn-blue btn-lg flex-1">Masuk untuk vote</a>`
                            : html`<span class="btn btn-outline btn-lg flex-1 cursor-default text-ink-3">${statusEvent(e) === 'segera' ? 'Voting belum dibuka' : 'Voting sudah ditutup'}</span>`}
                        <button type="button" class="btn btn-outline btn-lg btn-icon bg-white" data-share data-title="Dukung ${c.name} di by.vote" aria-label="Bagikan">${icon('share')}</button>
                    </div>
                </div>
                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    <section class="card p-5">
                        <h2 class="text-lg font-semibold">Pendukung teratas</h2>
                        <ol class="mt-3 space-y-2">${d.supporters.length ? d.supporters.map((s, i) => html`
                            <li class="flex items-center gap-3 text-sm"><span class="w-4 text-ink-3">${i + 1}</span>${supporterAvatar(s, 32)}
                                <span class="flex-1 truncate font-medium">${s.name}</span><span class="font-bold tabular-nums">${angka(s.total)}</span></li>`)
                            : html`<li class="text-sm text-ink-3">Belum ada pendukung.</li>`}</ol>
                    </section>
                    <section class="card p-5">
                        <h2 class="text-lg font-semibold">Pesan dukungan</h2>
                        <ul class="mt-3 space-y-3">${d.messages.length ? d.messages.map((m) => html`
                            <li class="rounded-card bg-cloud p-3 text-sm"><p class="text-ink-2">“${m.message}”</p><p class="mt-1 text-xs text-ink-3">${m.supporter.name}, ${sejak(m.created_at)}</p></li>`)
                            : html`<li class="text-sm text-ink-3">Belum ada pesan.</li>`}</ul>
                    </section>
                </div>
            </div>
        </div>
    </section>`;

    return { title: `${c.name}, ${e.name}`, html: out };
}
