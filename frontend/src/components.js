/* Komponen tampilan by.vote (port dari komponen Blade versi monolit). */
import { html, raw, cls } from './lib/html.js';
import { ICONS } from './lib/icons.js';
import { angka, rupiah, periode, sisa, statusEvent, tglBulan } from './lib/format.js';
import { auth } from './lib/api.js';

export const img = (p) => '/img/' + p;

export const icon = (name, size = 18, extra = '') =>
    raw(`<svg class="shrink-0 ${extra}" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${ICONS[name] || ''}</svg>`);

/** Avatar: foto (thumb) bila ada dan tidak disembunyikan, ikon untuk pendukung rahasia, atau inisial. */
export function avatar({ name = 'Pendukung', photo = null, src = null, size = 32, extra = '' } = {}) {
    const parts = String(name).trim().split(/\s+/);
    const initials = ((parts[0] || '?')[0] + ((parts[1] || '')[0] || '')).toUpperCase();
    const anon = name === 'Pendukung rahasia';
    const url = src || (photo ? img('people/thumb/' + photo) : null);
    return html`<span class="${cls('avatar', extra)}" style="width:${size}px;height:${size}px">${url
        ? html`<img src="${url}" alt="" width="${size}" height="${size}" loading="lazy" decoding="async">`
        : anon ? icon('eye-off', size > 36 ? 18 : 14) : initials}</span>`;
}

/** Avatar dari objek supporter API ({name, avatar, anonymous}). */
export const supporterAvatar = (s, size = 32) => avatar({ name: s?.name, photo: s?.anonymous ? null : s?.avatar, size });

export function candidatePhoto(c, { eager = false, thumb = false, extra = 'size-full object-cover' } = {}) {
    if (c.photo) {
        return html`<img src="${img((thumb ? 'people/thumb/' : 'people/') + c.photo)}" alt="Foto ${c.name}" width="${thumb ? 96 : 306}" height="${thumb ? 96 : 450}"
            loading="${eager ? 'eager' : 'lazy'}" decoding="async" ${eager ? raw('fetchpriority="high"') : ''} class="${cls('size-full object-cover', extra)}">`;
    }
    const palette = ['bg-blue text-white', 'bg-yellow text-navy', 'bg-pink text-white', 'bg-navy text-yellow'];
    const tone = palette[c.number % palette.length];
    const words = String(c.name).replace(/^Tim\s+/i, '').split(/\s+/);
    return html`<div class="${cls('grid size-full place-items-center', tone, extra)}" role="img" aria-label="Logo ${c.name}">
        <span class="${cls('font-extrabold tracking-tight', { 'text-5xl': !thumb })}">${words[0].slice(0, 2).toUpperCase()}</span></div>`;
}

export function eventBanner(e, { height = 'h-40', fill = false } = {}) {
    const bg = { pink: 'from-[#ff4fa3] to-[#ff7dbb]', navy: 'from-[#0a1128] to-[#1f3a68]' }[e.theme] || 'from-[#0a9ee0] to-[#5cc8f2]';
    return html`<div class="${cls('overflow-hidden bg-gradient-to-br', bg, fill ? 'absolute inset-0' : 'relative ' + height)}">
        <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" loading="lazy" class="drift absolute -top-6 right-4 w-40 opacity-80" aria-hidden="true">
        <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" loading="lazy" class="drift absolute -bottom-10 left-1/3 w-44 opacity-60" style="animation-delay:-5s" aria-hidden="true">
        <img src="${img('illus/ballot-box.webp')}" alt="" width="237" height="233" loading="lazy" decoding="async"
             class="${cls('float absolute right-3 bottom-0 w-auto drop-shadow-lg', { 'h-[88%]': !fill, 'hidden h-[80%] max-h-56 sm:block lg:right-72': fill })}">
    </div>`;
}

export function statusBadge(e) {
    const s = statusEvent(e);
    return html`<span class="flex flex-wrap items-center gap-1.5">${s === 'buka'
        ? html`<span class="badge badge-open badge-dot">Buka</span><span class="badge badge-live badge-dot">LIVE</span>`
        : s === 'segera'
            ? html`<span class="badge badge-soon badge-dot">Segera</span>`
            : html`<span class="badge badge-done badge-dot">${e.announced_at ? 'Diumumkan' : 'Selesai'}</span>`}</span>`;
}

export function eventCard(e) {
    const s = statusEvent(e);
    const url = '/event/' + e.slug;
    return html`<article class="card flex h-full flex-col overflow-hidden">
        <div class="relative">${eventBanner(e)}<div class="absolute top-3 left-3">${statusBadge(e)}</div></div>
        <div class="flex flex-1 flex-col p-5">
            <h3 class="text-lg leading-snug font-semibold"><a href="${url}" class="hover:text-blue-deep">${e.name}</a></h3>
            <p class="mt-1 text-sm text-ink-3">oleh ${e.organizer}</p>
            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-[13px] text-ink-2">
                <li class="flex items-center gap-1.5">${icon('calendar', 15)}${periode(e.start_at, e.end_at)}</li>
                <li class="flex items-center gap-1.5">${icon('pin', 15)}${e.location}</li>
                <li class="flex items-center gap-1.5">${icon('users', 15)}${e.categories_count} kategori, ${e.candidates_count} kandidat</li>
            </ul>
            <div class="mt-5 flex items-end justify-between gap-3">
                ${s === 'segera'
                    ? html`<div><p class="text-xl font-bold">Mulai ${tglBulan(e.start_at)}</p><p class="text-xs text-ink-3">voting belum dibuka</p></div>`
                    : html`<div><p class="text-xl font-bold tabular-nums">${angka(e.votes_total || 0)}</p><p class="text-xs text-ink-3">total suara</p></div>
                        ${s === 'buka' ? html`<span class="badge bg-pink-50 text-pink-deep">${icon('clock', 13)}Tutup dalam ${sisa(e.end_at)}</span>` : ''}`}
            </div>
            <div class="mt-5">
                ${s === 'segera' ? html`<a href="${url}?tab=info" class="btn btn-outline w-full">Lihat detail</a>`
                    : s === 'buka' ? html`<a href="${url}" class="btn btn-dark w-full">Masuk Arena</a>`
                        : html`<a href="${url}?tab=klasemen" class="btn btn-outline w-full">Lihat hasil</a>`}
            </div>
        </div>
    </article>`;
}

export function candidateCard(c, e, { rank, total, eager = false }) {
    const pct = Math.round(c.votes / Math.max(1, total) * 100);
    const open = statusEvent(e) === 'buka';
    const url = `/event/${e.slug}/kandidat/${c.id}`;
    const mine = c.my_votes || 0;
    return html`<article class="${cls('card lift group flex h-full flex-col overflow-hidden', { 'ring-2 ring-yellow': rank === 1 && c.votes > 0 })}" data-candidate="${c.id}">
        <a href="${url}" class="relative block aspect-[4/5] overflow-hidden bg-cloud">
            ${candidatePhoto(c, { eager, extra: 'size-full object-cover transition-transform duration-700 group-hover:scale-105' })}
            <span class="${cls('badge absolute top-3 left-3', rank === 1 ? 'bg-yellow text-navy' : 'bg-navy text-white')}">${rank === 1 ? icon('trophy', 13) : ''} #${rank}</span>
            <span class="badge absolute top-3 right-3 bg-white text-navy">No. ${String(c.number).padStart(2, '0')}</span>
            ${mine > 0 ? html`<span class="badge absolute bottom-3 left-3 bg-success text-white">${icon('check', 13)}Kamu memberi ${angka(mine)} suara</span>` : ''}
        </a>
        <div class="flex flex-1 flex-col p-4">
            <h3 class="font-semibold"><a href="${url}" class="hover:text-blue-deep">${c.name}</a></h3>
            <p class="text-[13px] text-ink-3">${c.origin}</p>
            <div class="mt-3 flex items-baseline justify-between text-[13px]">
                <span class="font-semibold tabular-nums" data-votes>${angka(c.votes)} suara</span>
                <span class="text-ink-3 tabular-nums" data-pct>${pct}%</span>
            </div>
            <div class="progress mt-1.5" role="presentation"><span data-bar style="width: ${pct}%" class="${cls({ '!bg-yellow': rank === 1 })}"></span></div>
            <div class="mt-4 flex gap-2">
                ${open
                    ? auth.user
                        ? html`<button type="button" class="${cls('btn flex-1', mine > 0 ? 'btn-outline' : 'btn-blue')}" data-vote-open data-id="${c.id}" data-name="${c.name}">${mine > 0 ? 'Vote lagi' : 'Vote'}</button>`
                        : html`<a href="/masuk?ke=${encodeURIComponent(location.pathname + location.search)}" class="btn btn-blue flex-1">Vote</a>`
                    : html`<span class="btn btn-outline flex-1 cursor-default text-ink-3">${statusEvent(e) === 'segera' ? 'Belum dibuka' : 'Ditutup'}</span>`}
                <button type="button" class="btn btn-outline btn-icon" data-share data-title="Dukung ${c.name} di by.vote" data-url="${location.origin + url}" aria-label="Bagikan ${c.name}">${icon('share', 16)}</button>
            </div>
        </div>
    </article>`;
}

export function productCard(p, highlight = false) {
    const ic = p.type === 'kartu' ? 'sim' : p.type === 'ballot' ? 'ballot' : 'signal';
    return html`<article class="${cls('card lift relative flex flex-col p-6', { 'border-2 !border-blue lg:py-8': highlight })}">
        <div class="flex items-start justify-between gap-3">
            <span class="grid size-11 place-items-center rounded-control bg-blue-50 text-blue-deep">${icon(ic, 20)}</span>
            ${highlight ? html`<span class="badge bg-yellow text-navy">Paling laris</span>` : ''}
        </div>
        <h3 class="mt-5 text-lg font-semibold">${p.name}</h3>
        <p class="mt-2 flex items-baseline gap-1.5">
            <span class="text-[28px] font-bold tracking-tight tabular-nums">${rupiah(p.price)}</span>
            ${p.validity_days ? html`<span class="text-sm text-ink-3">/${p.validity_days} hari</span>` : ''}
        </p>
        <p class="mt-3"><span class="vote-chip">${icon('ballot', 14)}+${p.vote_reward} suara</span></p>
        <hr class="my-5 border-line">
        <ul class="flex-1 space-y-2.5 text-sm text-ink-2">
            ${(p.features || []).map((f) => html`<li class="flex gap-2.5">${icon('check', 16, 'mt-0.5 text-success')}${f}</li>`)}
        </ul>
        <a href="/checkout/${p.slug}" class="${cls('btn mt-6 w-full', highlight ? 'btn-primary' : 'btn-dark')}">Beli &amp; dapat suara</a>
    </article>`;
}

export function sectionHeading({ eyebrow, title, lead, center = false, attrs = '' }) {
    return html`<div class="${cls('max-w-[640px]', { 'mx-auto text-center': center })}" ${raw(attrs)}>
        ${eyebrow ? html`<p class="eyebrow">${eyebrow}</p>` : ''}
        <h2 class="h-section mt-3">${raw(title)}</h2>
        ${lead ? html`<p class="lead mt-4">${lead}</p>` : ''}
    </div>`;
}

export const FAQ = [
    ['Berapa suara yang saya dapat dari setiap pembelian?', 'Minimal 2 suara. Kartu perdana memberi 2 suara, paket data 2 sampai 10 suara tergantung nilai paket, dan ballot 2 sampai 100 suara.'],
    ['Apakah suara bisa dipakai untuk beberapa kandidat?', 'Bisa. Suara tersimpan di Dompet Suara dan bebas kamu bagi ke kandidat dan event mana pun yang sedang buka.'],
    ['Berapa lama suara berlaku?', 'Suara berlaku 90 hari sejak didapat. Suara yang paling cepat kedaluwarsa otomatis dipakai lebih dulu.'],
    ['Apakah ada batas jumlah vote?', 'Maksimal 500 suara per akun per kategori per hari, supaya persaingan tetap adil.'],
    ['Apakah nomor HP saya terlihat publik?', 'Tidak. Nomormu tidak pernah ditampilkan. Kamu juga bisa menyembunyikan nama di feed dukungan.'],
];

export const faq = () => html`<div class="space-y-3">${FAQ.map(([q, a], i) => html`
    <details class="card group p-5" ${i === 0 ? raw('open') : ''}>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
            ${q}<span class="grid size-8 shrink-0 place-items-center rounded-control bg-cloud transition-transform group-open:rotate-45">${icon('plus', 16)}</span>
        </summary>
        <p class="mt-3 text-sm leading-relaxed text-ink-2">${a}</p>
    </details>`)}</div>`;

/** Navigasi halaman sebelumnya/berikutnya. href(page) membuat URL. */
export function pagination(meta, href) {
    if (!meta || meta.last_page <= 1) return '';
    const prev = meta.page > 1; const next = meta.page < meta.last_page;
    return html`<nav class="flex items-center justify-between gap-3 text-sm" aria-label="Halaman">
        <p class="text-ink-3">Hal. ${meta.page} dari ${meta.last_page}</p>
        <div class="flex gap-2">
            ${prev ? html`<a href="${href(meta.page - 1)}" class="btn btn-outline btn-sm" rel="prev">${icon('chevron-left', 14)}Sebelumnya</a>`
                : html`<span class="btn btn-outline btn-sm opacity-40" aria-disabled="true">${icon('chevron-left', 14)}Sebelumnya</span>`}
            ${next ? html`<a href="${href(meta.page + 1)}" class="btn btn-outline btn-sm" rel="next">Berikutnya</a>`
                : html`<span class="btn btn-outline btn-sm opacity-40" aria-disabled="true">Berikutnya</span>`}
        </div>
    </nav>`;
}

/** Grafik batang dengan sumbu Y bulat, garis bantu, tooltip, dan ringkasan. */
export function barChart({ points, title, caption, unit = 'suara', xLabel = null, labelEvery = 1, peakLabel = 'Puncak', badge = '', attrs = '' }) {
    const values = points.map((p) => p.value);
    const max = Math.max(1, ...values);
    const rawStep = max / 4;
    const mag = 10 ** Math.floor(Math.log10(Math.max(1, rawStep)));
    const step = [1, 2, 2.5, 5, 10].map((m) => m * mag).find((x) => x >= rawStep);
    const top = Math.max(4, Math.ceil(step * 4));
    const ticks = [4, 3, 2, 1, 0].map((i) => Math.round(top / 4 * i));
    const total = values.reduce((a, b) => a + b, 0);
    const peakIdx = values.indexOf(Math.max(...values));
    const avg = points.length ? Math.round(total / points.length) : 0;
    const n = points.length;
    return html`<section class="card p-6" ${raw(attrs)}>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 class="text-lg font-semibold">${title}</h2><p class="mt-1 text-sm text-ink-2">${caption}</p></div>${badge}
        </div>
        <dl class="mt-5 grid grid-cols-3 gap-3">
            ${[['Total', angka(total) + ' ' + unit], ['Rata-rata', angka(avg) + ' ' + unit], [peakLabel, points[peakIdx]?.label ?? '-']].map(([k, v], i) => html`
                <div class="${cls('rounded-control px-3 py-2.5', i === 0 ? 'bg-blue-50' : 'bg-cloud')}"><dt class="text-xs text-ink-2">${k}</dt><dd class="mt-0.5 text-base font-semibold tabular-nums">${v}</dd></div>`)}
        </dl>
        <div class="mt-6 grid grid-cols-[auto_1fr] gap-x-3">
            <div class="relative h-56 text-right text-[11px] text-ink-3 tabular-nums" aria-hidden="true">
                <span class="invisible block h-0 overflow-hidden">${angka(top)}</span>
                ${ticks.map((t, i) => html`<span class="absolute right-0 -translate-y-1/2" style="top:${i * 25}%">${angka(t)}</span>`)}
            </div>
            <div class="relative h-56" role="img" aria-label="${title}. Total ${angka(total)} ${unit}, tertinggi pada ${points[peakIdx]?.label ?? '-'}.">
                ${ticks.map((t, i) => html`<span class="${cls('absolute inset-x-0 border-t', i < 4 ? 'border-line' : 'border-ink-3/40')}" style="top:${i * 25}%"></span>`)}
                <div class="absolute inset-0 flex items-end gap-[3px] sm:gap-1.5">
                    ${points.map((p, i) => {
                        const h = p.value / top * 100;
                        const hi = (i === peakIdx && p.value > 0) || i === n - 1;
                        const edge = i < n * 0.2 ? 'left-0' : i >= n * 0.8 ? 'right-0' : 'left-1/2 -translate-x-1/2';
                        const tipAt = Math.min(Math.max(1, h), 62);
                        return html`<div class="group relative flex h-full flex-1 items-end" tabindex="0" aria-label="${p.label}: ${angka(p.value)} ${unit}">
                            <span class="${cls('bar-grow block w-full rounded-t-[4px] transition-colors', hi ? 'bg-blue' : 'bg-blue/30 group-hover:bg-blue/60 group-focus:bg-blue/60')}" style="height:${Math.max(1, h)}%;--i:${i}"></span>
                            <span class="pointer-events-none absolute ${edge} z-10 rounded-control bg-navy px-2.5 py-1.5 text-center text-[11px] whitespace-nowrap text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus:opacity-100" style="bottom:calc(${tipAt}% + 8px)">
                                <span class="block text-white/70">${p.label}</span><b class="text-sm tabular-nums">${angka(p.value)}</b> ${unit}
                            </span>
                        </div>`;
                    })}
                </div>
            </div>
            <div class="col-start-2 mt-2 flex gap-[3px] text-[11px] text-ink-3 tabular-nums sm:gap-1.5" aria-hidden="true">
                ${points.map((p, i) => html`<span class="flex-1 text-center">${(i % labelEvery === 0 || i === n - 1) ? p.label : ''}</span>`)}
            </div>
            ${xLabel ? html`<p class="col-start-2 mt-1 text-center text-xs text-ink-3">${xLabel}</p>` : ''}
        </div>
        <div class="mt-4 flex flex-wrap gap-4 text-xs text-ink-2">
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] bg-blue"></span>Tertinggi &amp; terbaru</span>
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] bg-blue/30"></span>Lainnya</span>
            <span class="text-ink-3">Arahkan kursor ke batang untuk detail.</span>
        </div>
    </section>`;
}

export function errorBlock({ code = 404, title = 'Halaman tidak ditemukan', message = 'Mungkin linknya salah atau event sudah dihapus.' } = {}) {
    return html`<section class="container-page max-w-xl pt-16 text-center">
        <img src="${img('illus/ballot-box.webp')}" alt="" width="237" height="233" class="mx-auto w-36">
        <p class="mt-4 text-sm font-semibold text-blue-deep">${code || ''}</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">${title}</h1>
        <p class="mt-3 text-ink-2">${message}</p>
        <a href="/" class="btn btn-dark mt-8">Kembali ke beranda</a>
    </section>`;
}

export const fieldError = (err, name, id = '') => (err?.field?.(name) ? html`<p ${id ? raw(`id="${id}"`) : ''} class="field-error">${err.field(name)}</p>` : '');
