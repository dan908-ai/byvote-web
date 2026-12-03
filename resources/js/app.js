/* by.vote: interaksi kecil tanpa framework (ringan untuk performa). */

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const fmt = (n) => new Intl.NumberFormat('id-ID').format(n);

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
            if (t) t.textContent = String(v).padStart(2, '0');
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
                const card = $(`[data-candidate="${c.id}"]`);
                if (!card) return;
                const v = $('[data-votes]', card); if (v) v.textContent = `${c.votes_label} suara`;
                const p = $('[data-pct]', card); if (p) p.textContent = `${c.pct}%`;
                const b = $('[data-bar]', card); if (b) b.style.width = `${c.pct}%`;
            });
            const total = $('[data-total-votes]'); if (total) total.textContent = fmt(data.total);
        } catch (_) { /* jaringan putus, coba lagi nanti */ }
    };
    setInterval(refresh, 10000);
}

/* OTP: hanya angka */
const otp = $('[data-otp]');
otp?.addEventListener('input', () => {
    otp.value = otp.value.replace(/\D/g, '').slice(0, 6);
});
