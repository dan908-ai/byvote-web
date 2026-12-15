import { html } from '../lib/html.js';
import { api, auth } from '../lib/api.js';
import { angka, STATUS_LABEL, statusEvent } from '../lib/format.js';
import { $, toast } from '../lib/ui.js';
import { icon, barChart } from '../components.js';
import { adminShell } from '../layout.js';

export default async function panitia({ query }) {
    const d = await api('/panitia/', { query: { event: query.get('event') } });
    const e = d.event;
    const nav = d.events.map((x) => ['/panitia?event=' + x.slug, x.name, 'calendar', e && x.id === e.id, 0]);

    const body = !e
        ? html`<div class="card p-8 text-center text-ink-2">Belum ada event yang kamu kelola.</div>`
        : html`<h2 class="text-xl font-semibold">${e.name}</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-4">${[['Total suara', angka(e.votes_total || 0)], ['Kategori', e.categories_count], ['Kandidat', e.candidates_count], ['Status', STATUS_LABEL[statusEvent(e)]]].map(([l, v]) => html`
            <div class="card p-5" data-reveal><p class="text-sm text-ink-3">${l}</p><p class="mt-1 text-2xl font-bold tabular-nums">${v}</p></div>`)}</div>
        <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            ${barChart({ points: d.hourly, title: 'Suara masuk per jam', caption: 'Suara yang masuk ke event ini dalam 24 jam terakhir, dikelompokkan per jam.', xLabel: 'Jam (WIB)', labelEvery: 4, peakLabel: 'Jam teramai', attrs: 'data-reveal' })}
            <section class="card self-start p-6">
                <div class="flex items-center justify-between gap-3">
                    <div><h2 class="text-lg font-semibold">Klasemen</h2><p class="mt-1 text-sm text-ink-2">5 teratas per kategori, persen dari total kategori.</p></div>
                    <button type="button" class="btn btn-outline btn-sm" data-export>${icon('download', 15)}Ekspor CSV</button>
                </div>
                ${d.standings.map((s) => html`<h3 class="mt-5 text-sm font-semibold text-ink-3">${s.category}</h3>
                    <ol class="mt-2 space-y-3 text-sm" data-grow>${s.rows.map((c, i) => {
                        const pct = Math.round(c.votes / Math.max(1, s.total) * 100);
                        return html`<li>
                            <div class="flex justify-between gap-3"><span><span class="text-ink-3">${i + 1}.</span> ${c.name}</span><span class="tabular-nums"><b>${angka(c.votes)}</b> <span class="text-ink-3">(${pct}%)</span></span></div>
                            <div class="progress mt-1.5 h-1.5"><span class="${i === 0 ? 'bg-yellow' : ''}" style="width:${pct}%"></span></div>
                        </li>`;
                    })}</ol>`)}
            </section>
        </div>`;

    return {
        title: 'Dashboard Panitia',
        layout: 'admin',
        html: adminShell({ role: 'panitia', eyebrow: 'Panitia', title: 'Pantau event <em>kamu</em>', nav, body }),
        mount(root) {
            // CSV diunduh lewat fetch karena butuh token login.
            $('[data-export]', root)?.addEventListener('click', async () => {
                try {
                    const res = await api(`/panitia/events/${e.slug}/export`, { raw: true });
                    const url = URL.createObjectURL(await res.blob());
                    const a = Object.assign(document.createElement('a'), { href: url, download: `hasil-${e.slug}.csv` });
                    document.body.append(a); a.click(); a.remove();
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
                } catch (err) { toast(err.message); }
            });
        },
    };
}
