import { html } from '../lib/html.js';
import { api, auth, homeOf, isStaff } from '../lib/api.js';
import { $, $$, showErrors, busy, replay, flash } from '../lib/ui.js';
import { go, redirect } from '../lib/nav.js';
import { icon } from '../components.js';
import { authShell } from '../layout.js';

const KEY = 'byvote_otp';
const saved = () => { try { return JSON.parse(sessionStorage.getItem(KEY)) || null; } catch (_) { return null; } };

/** Simpan halaman tujuan setelah masuk (hanya path internal, cegah open redirect). */
function rememberTarget(ke) {
    if (ke && /^\/(?![/\\])\S*$/.test(ke)) sessionStorage.setItem('byvote_after_login', ke);
}

async function sendOtp(msisdn) {
    const res = await api('/auth/otp', { method: 'POST', body: { msisdn } });
    sessionStorage.setItem(KEY, JSON.stringify(res));
    return res;
}

export async function login({ query }) {
    rememberTarget(query.get('ke'));

    const out = authShell(html`
        <a href="/" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ink-2 hover:text-navy">${icon('chevron-left', 16)}Kembali ke beranda</a>
        <h1 class="mt-3 text-[2.5rem] leading-[1.1] font-semibold tracking-[-0.02em]">Masuk pakai <em>nomor HP</em></h1>
        <p class="mt-3 text-ink-2">Tanpa kata sandi. Cukup kode OTP lewat SMS.</p>
        <form class="mt-7" novalidate data-login>
            <label for="msisdn" class="label">Nomor HP</label>
            <div class="flex min-h-[52px] items-center rounded-control border border-line bg-white focus-within:border-blue focus-within:ring-3 focus-within:ring-blue/20" data-field>
                <span class="flex items-center gap-1.5 border-r border-line px-3.5 text-sm font-semibold"><span aria-hidden="true">🇮🇩</span>+62</span>
                <input id="msisdn" name="msisdn" type="tel" inputmode="numeric" maxlength="13" data-msisdn autocomplete="tel-national" placeholder="812 3456 7890" class="min-w-0 flex-1 bg-transparent px-3.5 text-base outline-none" required aria-describedby="msisdn-help">
            </div>
            <p id="msisdn-help" class="mt-2 text-xs text-ink-3">Mulai dari angka 8. Nomor tidak pernah tampil publik.</p>
            <button type="submit" class="btn btn-dark btn-lg mt-6 w-full">Kirim kode OTP</button>
        </form>
        <div class="my-6 flex items-center gap-3 text-xs text-ink-3"><span class="h-px flex-1 bg-line"></span>belum punya nomor?<span class="h-px flex-1 bg-line"></span></div>
        <a href="/toko?tab=kartu" class="btn btn-outline btn-lg w-full">Beli kartu perdana, dapat 2 suara</a>
        <details class="mt-6 rounded-control bg-cloud px-3.5 py-2.5 text-xs text-ink-2" open>
            <summary class="cursor-pointer font-semibold text-navy">Akun demo</summary>
            <p class="mt-2 text-ink-3">Ketuk salah satu untuk mengisi nomor. Kode OTP tampil di layar berikutnya.</p>
            <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 tabular-nums">
                ${[['Pelanggan', '812 3456 0001'], ['Pelanggan 2', '812 3456 0002'], ['Panitia', '811 0000 0002'], ['Admin', '811 0000 0001']].map(([r, n]) => html`
                    <dt>${r}</dt><dd><button type="button" class="font-semibold text-blue-deep underline-offset-2 hover:underline" data-demo="${n.replace(/\s/g, '')}">${n}</button></dd>`)}
            </dl>
        </details>
        <p class="mt-6 text-xs leading-relaxed text-ink-3">Dengan masuk, kamu setuju dengan <a href="/bantuan#syarat" class="underline">Syarat &amp; Ketentuan</a> dan <a href="/bantuan#privasi" class="underline">Kebijakan Privasi</a> by.vote.</p>`);

    return {
        title: 'Masuk',
        html: out,
        layout: 'bare',
        bodyClass: 'bg-white',
        mount(root) {
            const form = $('[data-login]', root);
            $$('[data-demo]', root).forEach((b) => b.addEventListener('click', () => { form.msisdn.value = b.dataset.demo; form.msisdn.focus(); }));
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                busy(form, async () => {
                    try { await sendOtp(form.msisdn.value); go('/masuk/verifikasi'); } catch (err) { showErrors(form, err); }
                }, 'Mengirim kode…');
            });
        },
    };
}

export async function verify() {
    const otp = saved();
    if (!otp) redirect('/masuk');

    const out = authShell(html`
        <a href="/masuk" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-ink-2 hover:text-navy">${icon('chevron-left', 16)}Ganti nomor</a>
        <h1 class="mt-3 text-[2.5rem] leading-[1.1] font-semibold tracking-[-0.02em]">Masukkan <em>kode OTP</em></h1>
        <p class="mt-3 text-ink-2">Kode 6 digit dikirim ke ${otp.masked}. Berlaku ${otp.ttl_minutes} menit.</p>
        <div data-demo-box>${demoBox(otp.demo_otp)}</div>
        <form class="mt-6" data-verify>
            <label for="code" class="label">Kode OTP</label>
            <div class="relative w-fit" data-field>
                <div class="flex gap-2.5" aria-hidden="true">${[0, 1, 2, 3, 4, 5].map(() => html`<span class="grid size-12 place-items-center rounded-control border border-line bg-white text-xl font-semibold tabular-nums transition-colors duration-150 sm:size-[52px]" data-otp-box></span>`)}</div>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\\d{6}" class="absolute inset-0 size-full cursor-text bg-transparent text-transparent caret-transparent opacity-0 outline-none" required autofocus data-otp>
            </div>
            <button type="submit" class="btn btn-dark btn-lg mt-6 w-full">Verifikasi &amp; masuk</button>
        </form>
        <button type="button" class="btn btn-ghost mt-2 w-full" data-resend>Kirim ulang kode</button>
        <p class="mt-4 flex items-center gap-3 rounded-card bg-yellow-50 px-4 py-3 text-sm">${icon('gift', 18)}Akun baru dapat 2 suara sambutan setelah verifikasi.</p>`);

    return {
        title: 'Verifikasi OTP',
        html: out,
        layout: 'bare',
        bodyClass: 'bg-white',
        mount(root) {
            const form = $('[data-verify]', root);
            const input = $('[data-otp]', root);
            const boxes = $$('[data-otp-box]', root);
            const paint = () => {
                const v = input.value;
                const focused = document.activeElement === input;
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
            input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(0, 6); paint(); });
            input.addEventListener('focus', paint);
            input.addEventListener('blur', paint);
            input.focus();
            paint();

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                busy(form, async () => {
                    try {
                        const res = await api('/auth/verify', { method: 'POST', body: { msisdn: otp.msisdn, code: input.value } });
                        auth.token = res.token;
                        auth.user = res.user;
                        sessionStorage.removeItem(KEY);
                        if (res.toast) flash(res.toast);
                        const after = sessionStorage.getItem('byvote_after_login');
                        sessionStorage.removeItem('byvote_after_login');
                        go(!isStaff() && after ? after : homeOf(), { replace: true });
                    } catch (err) { showErrors(form, err); }
                }, 'Memverifikasi…');
            });

            // Kirim ulang dengan hitung mundur 45 detik.
            const resend = $('[data-resend]', root);
            let left = 45; let timer;
            const tick = () => {
                left -= 1;
                resend.textContent = left > 0 ? `Kirim ulang kode dalam 00:${String(left).padStart(2, '0')}` : 'Kirim ulang kode';
                resend.disabled = left > 0;
                if (left <= 0) clearInterval(timer);
            };
            const start = () => { left = 46; tick(); timer = setInterval(tick, 1000); };
            start();
            resend.addEventListener('click', async () => {
                try {
                    const res = await sendOtp(otp.msisdn);
                    Object.assign(otp, res);
                    $('[data-demo-box]', root).innerHTML = String(demoBox(res.demo_otp));
                    start();
                } catch (err) { showErrors(form, err); }
            });
            return () => clearInterval(timer);
        },
    };
}

function demoBox(code) {
    if (!code) return '';
    return html`<div class="mt-5 rounded-card border border-yellow bg-yellow-50 p-4 text-sm" role="note">
        <p class="font-semibold">Mode prototipe</p>
        <p class="mt-1">Belum ada SMS gateway, jadi kode ditampilkan di sini: <strong class="text-lg tracking-widest tabular-nums">${code}</strong></p>
    </div>`;
}
