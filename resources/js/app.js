/* by.vote: interaksi kecil tanpa framework (ringan untuk performa). */

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const fmt = (n) => new Intl.NumberFormat('id-ID').format(n);
const motionOk = !matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Ulang animasi CSS satu kali (bump/flash) */
function replay(el, cls) {
    if (!motionOk || !el) return;
    el.classList.toggle(cls, false);
    void el.offsetWidth;
    el.classList.toggle(cls, true);
}

/* Hitung naik angka: <span data-count-up="1234">0</span> */
function countUp(el) {
    const target = Number(el.dataset.countUp);
    const suffix = el.dataset.suffix || '';
    if (!motionOk || !target) { el.textContent = fmt(target) + suffix; return; }
    const dur = 1200;
    const t0 = performance.now();
    const step = (t) => {
        const k = Math.min(1, (t - t0) / dur);
        const eased = 1 - Math.pow(1 - k, 3);
        el.textContent = fmt(Math.round(target * eased)) + suffix;
        if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

/* Bar progres tumbuh dari 0 */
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

/* Muncul saat discroll */
const revealEls = $$('[data-reveal]');
const countEls = $$('[data-count-up]');
if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (!e.isIntersecting) return;
            const el = e.target;
            io.unobserve(el);
            if (el.hasAttribute('data-count-up')) { countUp(el); return; }
            el.classList.add('is-in');
            growBars(el);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    revealEls.forEach((el) => io.observe(el));
    countEls.forEach((el) => io.observe(el));
} else {
    revealEls.forEach((el) => el.classList.add('is-in'));
    countEls.forEach(countUp);
}
$$('[data-grow]').forEach(growBars);

/* Toast */
function toast(message) {
    const root = $('#toast-root');
    if (!root) return;
    root.innerHTML = '';
    const el = document.createElement('div');
    el.className = 'toast pointer-events-auto flex max-w-md items-start gap-3 rounded-card bg-navy px-4 py-3 text-sm text-white shadow-xl';
    el.textContent = message;
    root.appendChild(el);
    setTimeout(() => el.remove(), 4500);
}
$$('#toast-root .toast').forEach((el) => setTimeout(() => el.remove(), 5000));

/* Hitung mundur */
function tickCountdowns() {
    $$('[data-countdown]').forEach((el) => {
        const end = Number(el.dataset.countdown) * 1000;
        let s = Math.max(0, Math.floor((end - Date.now()) / 1000));
        const parts = { d: Math.floor(s / 86400), h: Math.floor((s % 86400) / 3600), m: Math.floor((s % 3600) / 60), s: s % 60 };
        for (const [k, v] of Object.entries(parts)) {
            const t = el.querySelector(`[data-${k}]`);
            const next = String(v).padStart(2, '0');
            if (t && t.textContent !== next) {
                t.textContent = next;
                t.setAttribute('data-cd-part', '');
                replay(t, 'tick');
            }
        }
    });
}
if ($('[data-countdown]')) {
    tickCountdowns();
    setInterval(tickCountdowns, 1000);
}

/* Bagikan */
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-share]');
    if (!btn) return;
    const url = btn.dataset.url || location.href;
    const title = btn.dataset.title || document.title;
    try {
        if (navigator.share) {
            await navigator.share({ title, url });
        } else {
            await navigator.clipboard.writeText(url);
            toast('Link disalin. Bagikan ke temanmu!');
        }
    } catch (_) { /* dibatalkan pengguna */ }
});

/* Dialog vote */
const dialog = $('#vote-dialog');
if (dialog) {
    const form = $('[data-vote-form]', dialog);
    const amount = $('[data-amount]', dialog);
    const msg = $('[data-message]', dialog);
    const count = $('[data-count]', dialog);
    let lastTrigger = null;

    const clamp = (v) => Math.min(Number(amount.max) || 1, Math.max(1, Math.round(Number(v) || 1)));

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-vote-open]');
        if (!trigger) return;
        lastTrigger = trigger;
        form.action = trigger.dataset.action;
        $('[data-vote-name]', dialog).textContent = trigger.dataset.name;
        $$('[data-return-link]', dialog).forEach((a) => {
            const u = new URL(a.href);
            u.searchParams.set('kembali', trigger.dataset.id);
            a.href = u.toString();
        });
        dialog.showModal();
        if (!form.hidden) amount.focus();
    });

    $$('[data-dialog-close]', dialog).forEach((b) => b.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => lastTrigger?.focus());

    $$('[data-step]', dialog).forEach((b) => b.addEventListener('click', () => { amount.value = clamp(Number(amount.value) + Number(b.dataset.step)); }));
    $$('[data-preset]', dialog).forEach((b) => b.addEventListener('click', () => { amount.value = clamp(b.dataset.preset === 'max' ? amount.max : b.dataset.preset); }));
    amount.addEventListener('change', () => { amount.value = clamp(amount.value); });
    msg?.addEventListener('input', () => { count.textContent = msg.value.length; });
    form.addEventListener('submit', () => {
        const submit = form.querySelector('[type=submit]');
        submit.disabled = true;
        submit.textContent = 'Mengirim…';
    });

    // Buka otomatis setelah kembali dari checkout (Flow B).
    const auto = new URLSearchParams(location.search).get('vote');
    if (auto) $(`[data-vote-open][data-id="${CSS.escape(auto)}"]`)?.click();
}

/* Polling live leaderboard (hanya saat tab terlihat) */
const live = $('[data-live-url]');
if (live) {
    const url = live.dataset.liveUrl;
    const refresh = async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            data.candidates.forEach((c) => {
                $$(`[data-candidate="${c.id}"]`).forEach((card) => {
                    const v = $('[data-votes]', card);
                    const label = `${c.votes_label} suara`;
                    if (v && v.textContent.trim() !== label) { v.textContent = label; replay(v, 'bump'); replay(card, 'flash'); }
                    const p = $('[data-pct]', card); if (p) p.textContent = `${c.pct}%`;
                    const b = $('[data-bar]', card); if (b) b.style.width = `${c.pct}%`;
                });
            });
            // Urutkan ulang daftar peringkat dengan animasi FLIP.
            $$('[data-rank-list]').forEach((list) => {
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
                    if (!dy) return;
                    el.animate([{ transform: `translateY(${dy}px)` }, { transform: 'none' }], { duration: 500, easing: 'cubic-bezier(.2,.8,.2,1)' });
                });
            });
            const total = $('[data-total-votes]');
            if (total && total.textContent !== fmt(data.total)) { total.textContent = fmt(data.total); replay(total, 'bump'); }
        } catch (_) { /* jaringan putus, coba lagi nanti */ }
    };
    setInterval(refresh, 10000);
}

/* OTP: hanya angka */
const otp = $('[data-otp]');
if (otp) {
    const boxes = $$('[data-otp-box]');
    const paint = () => {
        const v = otp.value;
        const focused = document.activeElement === otp;
        boxes.forEach((b, i) => {
            const had = b.textContent;
            b.textContent = v[i] || '';
            const active = focused && i === Math.min(v.length, boxes.length - 1);
            b.classList.toggle('border-blue', active);
            b.classList.toggle('ring-3', active);
            b.classList.toggle('ring-blue/20', active);
            b.classList.toggle('bg-cloud', !!v[i]);
            if (v[i] && !had) replay(b, 'bump');
        });
    };
    otp.addEventListener('input', () => {
        otp.value = otp.value.replace(/\D/g, '').slice(0, 6);
        paint();
    });
    otp.addEventListener('focus', paint);
    otp.addEventListener('blur', paint);
    paint();
}

/* Tombol kirim ulang OTP dengan hitung mundur */
$$('[data-resend]').forEach((btn) => {
    let left = Number(btn.dataset.resend);
    const label = btn.textContent;
    btn.disabled = true;
    const t = setInterval(() => {
        left -= 1;
        btn.textContent = left > 0 ? `Kirim ulang kode dalam 00:${String(left).padStart(2, '0')}` : label;
        if (left <= 0) { btn.disabled = false; clearInterval(t); }
    }, 1000);
    btn.textContent = `Kirim ulang kode dalam 00:${String(left).padStart(2, '0')}`;
});

/* Toko: ?tab=ballot langsung ke bagiannya */
const tabParam = new URLSearchParams(location.search).get('tab');
if (tabParam && !location.hash && document.getElementById(tabParam)?.matches('section')) {
    document.getElementById(tabParam).scrollIntoView({ block: 'start' });
}

/* Carousel testimoni */
$$('[data-carousel]').forEach((root) => {
    const track = $('[data-carousel-track]', root);
    const go = (dir) => {
        const card = track.firstElementChild;
        const step = card ? card.getBoundingClientRect().width + 20 : track.clientWidth;
        track.scrollBy({ left: dir * step, behavior: motionOk ? 'smooth' : 'auto' });
    };
    $('[data-carousel-prev]', root)?.addEventListener('click', () => go(-1));
    $('[data-carousel-next]', root)?.addEventListener('click', () => go(1));
});

/* Judul muncul per kata (gaya referensi): pecah teks jadi <span class="w"> tanpa mengubah <em>. */
if (motionOk) {
    const heads = $$('[data-words], main h1, .h-section');
    let n = 0;
    const split = (el) => {
        el.setAttribute('data-words', '');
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
    };
    const wio = 'IntersectionObserver' in window && new IntersectionObserver((entries) => {
        entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-in'); wio.unobserve(e.target); } });
    }, { threshold: 0.2 });
    heads.forEach((h) => { n = 0; split(h); wio ? wio.observe(h) : h.classList.add('is-in'); });
}

/* Admin: tombol +/- konversi dan hitung ulang Rp per suara */
$$('[data-conv-row]').forEach((row) => {
    const input = $('input[type=number]', row);
    const rate = $('[data-conv-rate]', row);
    const sync = () => {
        input.value = Math.min(1000, Math.max(2, Math.round(Number(input.value) || 2)));
        rate.textContent = fmt(Math.floor(Number(row.dataset.price) / Number(input.value)));
        replay(input, 'bump');
    };
    $$('[data-conv-step]', row).forEach((b) => b.addEventListener('click', () => { input.value = Number(input.value) + Number(b.dataset.convStep); sync(); }));
    input.addEventListener('change', sync);
});

/* Nomor HP: +62 sudah tersedia, jadi isian selalu dimulai dari angka 8 (0 atau 62 di depan dibuang). */
$$('[data-msisdn]').forEach((el) => {
    const clean = () => { el.value = el.value.replace(/\D/g, '').replace(/^(62|0)+/, '').slice(0, 13); };
    el.addEventListener('input', clean);
    el.addEventListener('paste', () => requestAnimationFrame(clean));
});

/* Konfirmasi keluar untuk semua role */
const logoutDialog = $('#logout-dialog');
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('[data-logout]') || !logoutDialog || form.dataset.confirmed) return;
    e.preventDefault();
    logoutDialog.showModal();
    $('[data-logout-yes]', logoutDialog).onclick = () => { form.dataset.confirmed = '1'; logoutDialog.close(); form.submit(); };
});
$$('[data-logout-no]').forEach((b) => b.addEventListener('click', () => logoutDialog.close()));
logoutDialog?.addEventListener('click', (e) => { if (e.target === logoutDialog) logoutDialog.close(); });

/* Konfirmasi hapus (admin): form dengan data-confirm */
const confirmDialog = $('#confirm-dialog');
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('[data-confirm]') || !confirmDialog || form.dataset.confirmed) return;
    e.preventDefault();
    $('[data-confirm-text]', confirmDialog).textContent = form.dataset.confirm;
    confirmDialog.showModal();
    $('[data-confirm-yes]', confirmDialog).onclick = () => { form.dataset.confirmed = '1'; confirmDialog.close(); form.submit(); };
});
$('[data-confirm-no]')?.addEventListener('click', () => confirmDialog.close());
confirmDialog?.addEventListener('click', (e) => { if (e.target === confirmDialog) confirmDialog.close(); });

/* Hemat CPU: animasi berulang hanya jalan saat bagiannya terlihat di layar */
if ('IntersectionObserver' in window) {
    const offscreen = new IntersectionObserver((es) => es.forEach((e) => e.target.classList.toggle('is-offscreen', !e.isIntersecting)), { rootMargin: '100px' });
    $$('.float, .drift, .spin-slow, .band, .ticker-track').forEach((el) => offscreen.observe(el));
}
