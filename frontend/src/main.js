/* by.vote frontend: aplikasi satu halaman (SPA) yang mengambil semua data dari backend API. */
import './css/app.css';
import { html, raw } from './lib/html.js';
import { api, auth, loadMe, isStaff, homeOf } from './lib/api.js';
import { enhance, showFlash, toast, flash, confirmLogout, $, $$ } from './lib/ui.js';
import { angka } from './lib/format.js';
import { navbar, footer, bottomNav, voteDialog, globalDialogs } from './layout.js';
import { errorBlock } from './components.js';
import { routes } from './routes.js';
import { registerNav } from './lib/nav.js';

document.documentElement.classList.add('js');
const app = document.getElementById('app');
let cleanup = null;
let renderId = 0;

function match(path) {
    for (const r of routes) {
        const m = path.match(r.re);
        if (m) return { route: r, params: m.groups || {} };
    }
    return null;
}

function setTitle(t) {
    document.title = t ? `${t} · by.vote` : 'by.vote · Beli Kuota, Dapat Suara, Dukung Jagoanmu';
}

/** Render halaman sesuai URL sekarang. */
async function render({ scroll = true } = {}) {
    const id = ++renderId;
    const url = new URL(location.href);
    const path = url.pathname.replace(/\/+$/, '') || '/';
    const found = match(path);
    const ctx = { path, params: found?.params || {}, query: url.searchParams, url };

    // Penjaga akses (setara middleware di versi monolit).
    if (found) {
        const r = found.route;
        if (r.guest && auth.user) return go(homeOf(), { replace: true });
        if ((r.auth || r.role) && !auth.user) return go('/masuk?ke=' + encodeURIComponent(path + url.search), { replace: true });
        if (r.role && auth.user.role !== r.role) return go(homeOf(), { replace: true });
        // Admin dan panitia tetap di area masing-masing.
        if (!r.role && !r.staffOk && isStaff()) return go(homeOf(), { replace: true });
    }

    let page;
    try {
        page = found ? await found.route.page(ctx) : { title: 'Halaman tidak ditemukan', html: errorBlock() };
    } catch (e) {
        if (e?.redirect) return go(e.redirect, { replace: true });
        const code = e?.status || 500;
        page = {
            title: 'Terjadi kesalahan',
            html: errorBlock(code === 404
                ? {}
                : code === 403 ? { code, title: 'Akses ditolak', message: e.message }
                    : { code: code || '', title: 'Server belum bisa dihubungi', message: e.message || 'Coba muat ulang halaman sebentar lagi.' }),
        };
    }
    if (id !== renderId) return; // ada navigasi lain yang lebih baru

    const paint = () => {
        cleanup?.();
        cleanup = null;
        setTitle(page.title);
        document.body.className = 'min-h-dvh ' + (page.bodyClass || 'bg-cloud');
        const bare = page.layout === 'bare' || page.layout === 'admin';
        app.innerHTML = String(html`
            <a href="#konten" class="skip-link">Langsung ke konten</a>
            ${bare ? '' : navbar(path, page.overlayNav)}
            ${page.layout === 'admin' ? page.html : html`<main id="konten" class="${bare ? '' : 'pb-28 lg:pb-0'}">${page.html}</main>`}
            ${bare ? '' : footer()}
            ${bare ? '' : bottomNav(path)}
            ${auth.user && !isStaff() ? voteDialog() : ''}
            ${globalDialogs()}
            <div id="toast-root" class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex justify-center px-4" aria-live="polite" role="status"></div>`);
        enhance(app);
        cleanup = page.mount?.(app, ctx) || null;
        if (scroll) {
            const target = url.hash && document.getElementById(url.hash.slice(1));
            target ? target.scrollIntoView() : window.scrollTo(0, 0);
        }
        showFlash();
    };

    if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) document.startViewTransition(paint);
    else paint();
}

/** Pindah halaman tanpa memuat ulang. */
export function go(to, { replace = false } = {}) {
    const u = new URL(to, location.href);
    if (u.origin !== location.origin) { location.href = to; return; }
    // Anchor di halaman yang sama: cukup gulir.
    if (u.pathname === location.pathname && u.search === location.search && u.hash) {
        history.pushState(null, '', u);
        document.getElementById(u.hash.slice(1))?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    history[replace ? 'replaceState' : 'pushState'](null, '', u);
    render();
}

/** Muat ulang halaman sekarang (mis. setelah aksi admin). */
export const refresh = () => render({ scroll: false });

document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.target === '_blank' || a.hasAttribute('download')) return;
    const href = a.getAttribute('href');
    if (!href || href.startsWith('http') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
    if (href.startsWith('#')) return; // anchor biasa
    e.preventDefault();
    go(href);
});
window.addEventListener('popstate', () => render({ scroll: false }));

/* Keluar (semua role) */
document.addEventListener('click', async (e) => {
    if (!e.target.closest('[data-logout]')) return;
    e.preventDefault();
    if (!(await confirmLogout())) return;
    try { await api('/auth/logout', { method: 'POST' }); } catch (_) { /* token sudah tidak berlaku */ }
    auth.token = null;
    auth.user = null;
    go('/');
});

/* Dialog vote: dibuka dari tombol [data-vote-open] di kartu kandidat / profil. */
let lastTrigger = null;
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-vote-open]');
    if (!trigger) return;
    openVote(trigger);
});

export function openVote(trigger) {
    const dialog = $('#vote-dialog');
    if (!dialog) return;
    lastTrigger = trigger;
    const form = $('[data-vote-form]', dialog);
    const bal = auth.user?.balance ?? 0;
    form.hidden = bal < 1;
    $('[data-vote-empty]', dialog).hidden = bal >= 1;
    form.dataset.id = trigger.dataset.id;
    $('[data-vote-name]', dialog).textContent = trigger.dataset.name;
    const amount = $('[data-amount]', dialog);
    amount.max = Math.min(bal, 500);
    amount.value = Math.min(2, Math.max(1, bal));
    $$('[data-balance]', dialog).forEach((el) => { el.textContent = angka(bal); });
    $('[data-vote-error]', dialog).hidden = true;
    $$('[data-return-link]', dialog).forEach((a) => {
        const u = new URL(a.getAttribute('href'), location.origin);
        u.searchParams.set('kembali', trigger.dataset.id);
        a.setAttribute('href', u.pathname + u.search);
    });
    dialog.showModal();
    if (!form.hidden) amount.focus();
}

document.addEventListener('click', (e) => {
    const dialog = e.target.closest('#vote-dialog');
    if (!dialog) return;
    const amount = $('[data-amount]', dialog);
    const clamp = (v) => Math.min(Number(amount.max) || 1, Math.max(1, Math.round(Number(v) || 1)));
    if (e.target === dialog || e.target.closest('[data-dialog-close]')) dialog.close();
    const step = e.target.closest('[data-step]');
    if (step) amount.value = clamp(Number(amount.value) + Number(step.dataset.step));
    const preset = e.target.closest('[data-preset]');
    if (preset) amount.value = clamp(preset.dataset.preset === 'max' ? amount.max : preset.dataset.preset);
    if (e.target.closest('[data-return-link]')) dialog.close();
});
document.addEventListener('input', (e) => {
    if (e.target.matches('#vote-dialog [data-message]')) $('#vote-dialog [data-count]').textContent = e.target.value.length;
});
document.addEventListener('close', (e) => { if (e.target.id === 'vote-dialog') lastTrigger?.focus(); }, true);

document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-vote-form]');
    if (!form) return;
    e.preventDefault();
    const btn = form.querySelector('[type=submit]');
    const err = $('[data-vote-error]', form);
    btn.disabled = true;
    btn.textContent = 'Mengirim…';
    try {
        const res = await api('/vote/' + form.dataset.id, {
            method: 'POST',
            body: { amount: Number(form.amount.value), message: form.message.value || null, anonymous: form.anonymous.checked },
        });
        auth.user.balance = res.balance;
        $('#vote-dialog').close();
        form.reset();
        flash(res.message);
        refresh();
    } catch (ex) {
        err.textContent = ex.errors ? Object.values(ex.errors)[0][0] : ex.message;
        err.hidden = false;
        if (ex.data?.reason === 'insufficient') {
            form.hidden = true;
            $('#vote-dialog [data-vote-empty]').hidden = false;
        }
    } finally {
        btn.disabled = false;
        btn.textContent = 'Kirim Dukungan';
    }
});

registerNav(go, refresh);

/* Mulai */
(async () => {
    await loadMe();
    await render();
})();

