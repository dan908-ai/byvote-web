/* Interaksi kecil tanpa framework (port dari app.js versi monolit), dipanggil ulang setiap halaman dirender. */
import { angka } from './format.js';

export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];
export const motionOk = !matchMedia('(prefers-reduced-motion: reduce)').matches;

export function replay(el, c) {
    if (!motionOk || !el) return;
    el.classList.toggle(c, false);
    void el.offsetWidth;
    el.classList.toggle(c, true);
}

function countUp(el) {
    const target = Number(el.dataset.countUp);
    if (!motionOk || !target) { el.textContent = angka(target); return; }
    const t0 = performance.now();
    const step = (t) => {
        const k = Math.min(1, (t - t0) / 1200);
        el.textContent = angka(Math.round(target * (1 - Math.pow(1 - k, 3))));
        if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

function growBars(root) {
    if (!motionOk) return;
    $$('.progress > span', root).forEach((bar) => {
        const w = bar.style.width;
        bar.style.transition = 'none';
        bar.style.width = '0%';
        void bar.offsetWidth;
        bar.style.transition = '';
        requestAnimationFrame(() => { bar.style.width = w; });
    });
}

let io; let wio; let offscreen;
function observers() {
    if (io || !('IntersectionObserver' in window)) return;
    io = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (!e.isIntersecting) return;
        io.unobserve(e.target);
        if (e.target.hasAttribute('data-count-up')) { countUp(e.target); return; }
        e.target.classList.add('is-in');
        growBars(e.target);
    }), { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    wio = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('is-in'); wio.unobserve(e.target); }
    }), { threshold: 0.2 });
    offscreen = new IntersectionObserver((es) => es.forEach((e) => e.target.classList.toggle('is-offscreen', !e.isIntersecting)), { rootMargin: '100px' });
}

/** Judul muncul per kata: pecah teks jadi <span class="w"> tanpa mengubah <em>. */
function splitWords(el) {
    if (el.dataset.split) return;
    el.dataset.split = '1';
    el.setAttribute('data-words', '');
    let n = 0;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach((t) => {
        const frag = document.createDocumentFragment();
        t.textContent.split(/(\s+)/).forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.append(part); return; }
            const s = document.createElement('span');
            s.className = 'w';
            s.style.setProperty('--w', n++);
            s.textContent = part;
            frag.append(s);
        });
        t.replaceWith(frag);
    });
}

/** Pasang animasi dan perilaku kecil pada isi halaman yang baru dirender. */
export function enhance(root = document) {
    observers();
    const reveal = $$('[data-reveal]', root);
    const counts = $$('[data-count-up]', root);
    if (io) { reveal.forEach((el) => io.observe(el)); counts.forEach((el) => io.observe(el)); }
    else { reveal.forEach((el) => el.classList.add('is-in')); counts.forEach(countUp); }
    $$('[data-grow]', root).forEach(growBars);

    if (motionOk) {
        $$('[data-words], main h1, .h-section', root).forEach((h) => { splitWords(h); wio ? wio.observe(h) : h.classList.add('is-in'); });
    }

    // Carousel testimoni
    $$('[data-carousel]', root).forEach((c) => {
        const track = $('[data-carousel-track]', c);
        const go = (dir) => {
            const card = track.firstElementChild;
            const step = card ? card.getBoundingClientRect().width + 20 : track.clientWidth;
            track.scrollBy({ left: dir * step, behavior: motionOk ? 'smooth' : 'auto' });
        };
        $('[data-carousel-prev]', c)?.addEventListener('click', () => go(-1));
        $('[data-carousel-next]', c)?.addEventListener('click', () => go(1));
    });

    // Nomor HP: +62 sudah tersedia, isian dimulai dari 8.
    $$('[data-msisdn]', root).forEach((el) => {
        const clean = () => { el.value = el.value.replace(/\D/g, '').replace(/^(62|0)+/, '').slice(0, 13); };
        el.addEventListener('input', clean);
        el.addEventListener('paste', () => requestAnimationFrame(clean));
    });

    if (offscreen) $$('.float, .drift, .spin-slow, .band, .ticker-track', root).forEach((el) => offscreen.observe(el));
    tickCountdowns();
}

/* Hitung mundur event */
export function tickCountdowns() {
    $$('[data-countdown]').forEach((el) => {
        const end = Number(el.dataset.countdown) * 1000;
        const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
        const parts = { d: Math.floor(s / 86400), h: Math.floor((s % 86400) / 3600), m: Math.floor((s % 3600) / 60), s: s % 60 };
        for (const [k, v] of Object.entries(parts)) {
            const t = el.querySelector(`[data-${k}]`);
            const next = String(v).padStart(2, '0');
            if (t && t.textContent !== next) { t.textContent = next; replay(t, 'tick'); }
        }
    });
}
setInterval(tickCountdowns, 1000);

/* Toast */
export function toast(message) {
    const root = $('#toast-root');
    if (!root || !message) return;
    root.innerHTML = '';
    const el = document.createElement('div');
    el.className = 'toast pointer-events-auto flex max-w-md items-start gap-3 rounded-card bg-navy px-4 py-3 text-sm text-white shadow-xl';
    el.textContent = message;
    root.appendChild(el);
    setTimeout(() => el.remove(), 4500);
}
/** Toast yang muncul setelah pindah halaman. */
export const flash = (m) => sessionStorage.setItem('byvote_toast', m);
export function showFlash() {
    const m = sessionStorage.getItem('byvote_toast');
    if (m) { sessionStorage.removeItem('byvote_toast'); toast(m); }
}

/* Bagikan */
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-share]');
    if (!btn) return;
    const url = btn.dataset.url || location.href;
    const title = btn.dataset.title || document.title;
    try {
        if (navigator.share) await navigator.share({ title, url });
        else { await navigator.clipboard.writeText(url); toast('Link disalin. Bagikan ke temanmu!'); }
    } catch (_) { /* dibatalkan */ }
});

/** Dialog konfirmasi hapus. Mengembalikan Promise<boolean>. */
export function confirmDelete(text) {
    const d = $('#confirm-dialog');
    return new Promise((resolve) => {
        $('[data-confirm-text]', d).textContent = text;
        const done = (v) => { d.close(); resolve(v); };
        $('[data-confirm-yes]', d).onclick = () => done(true);
        $('[data-confirm-no]', d).onclick = () => done(false);
        d.onclick = (e) => { if (e.target === d) done(false); };
        d.showModal();
    });
}

export function confirmLogout() {
    const d = $('#logout-dialog');
    return new Promise((resolve) => {
        const done = (v) => { d.close(); resolve(v); };
        $('[data-logout-yes]', d).onclick = () => done(true);
        $('[data-logout-no]', d).onclick = () => done(false);
        d.onclick = (e) => { if (e.target === d) done(false); };
        d.showModal();
    });
}

/** Ambil isi form jadi objek (checkbox -> boolean). */
export function formData(form) {
    const out = {};
    $$('input, select, textarea', form).forEach((el) => {
        if (!el.name || el.disabled) return;
        if (el.type === 'checkbox') out[el.name] = el.checked;
        else if (el.type === 'radio') { if (el.checked) out[el.name] = el.value; }
        else out[el.name] = el.value;
    });
    return out;
}

/** Tampilkan pesan error validasi Laravel di bawah input bernama sama. */
export function showErrors(form, err) {
    $$('[data-error-for]', form).forEach((p) => p.remove());
    $$('.border-danger', form).forEach((el) => el.classList.remove('border-danger'));
    const errors = err?.errors || {};
    let first = null;
    Object.entries(errors).forEach(([name, msgs]) => {
        const el = form.querySelector(`[name="${CSS.escape(name)}"]`);
        const p = document.createElement('p');
        p.className = 'field-error';
        p.dataset.errorFor = name;
        p.textContent = msgs[0];
        if (el) {
            el.classList.add('border-danger');
            (el.closest('[data-field]') || el).insertAdjacentElement('afterend', p);
            first ??= el;
        } else form.prepend(p);
    });
    if (!Object.keys(errors).length && err) toast(err.message);
    first?.focus();
}

/** Kunci tombol submit selama request berjalan. */
export async function busy(form, fn, label = 'Memproses…') {
    const btn = form.querySelector('[type=submit]') || document.querySelector(`[form="${form.id}"]`);
    const old = btn?.innerHTML;
    if (btn) { btn.disabled = true; btn.textContent = label; }
    try { return await fn(); } finally { if (btn) { btn.disabled = false; btn.innerHTML = old; } }
}
