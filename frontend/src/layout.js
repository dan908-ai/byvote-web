/* Kerangka halaman: navbar, footer, navigasi bawah, dialog, dan shell admin/panitia/masuk. */
import { html, raw, cls } from './lib/html.js';
import { angka } from './lib/format.js';
import { auth } from './lib/api.js';
import { icon, avatar, img } from './components.js';

const isActive = (path, pattern) => (pattern instanceof RegExp ? pattern.test(path) : path === pattern);

export function navbar(path, overlay = false) {
    const u = auth.user;
    const links = [
        ['/', 'Beranda', '/'],
        ['/event', 'Event', /^\/event/],
        ['/toko', 'Dapatkan Suara', '/toko'],
        ['/#cara-kerja', 'Cara Kerja', null],
        ['/bantuan', 'Bantuan', '/bantuan'],
    ];
    // Dompet Suara hanya muncul setelah pengguna masuk.
    if (u) links.splice(3, 0, ['/dompet', 'Dompet Suara', '/dompet']);
    return html`<header class="${cls('site-nav z-30 pt-4 sm:pt-6', overlay ? 'absolute inset-x-0 top-0' : 'relative')}">
        <div class="mx-auto w-full max-w-[1280px] px-4 sm:px-6 xl:px-0">
            <nav class="flex h-16 items-center justify-between gap-4 rounded-card border border-white/60 bg-white/95 pr-2 pl-4 shadow-[0_8px_24px_-12px_rgb(10_17_40/0.25)] backdrop-blur" aria-label="Navigasi utama">
                <a href="/" class="shrink-0" aria-label="by.vote, ke beranda"><img src="${img('byvote-logo-on-light.svg')}" alt="by.vote" width="88" height="44" class="h-11 w-auto"></a>
                <ul class="hidden items-center gap-1 rounded-control bg-cloud p-1 lg:flex">
                    ${links.map(([href, label, pat]) => {
                        const on = pat && isActive(path, pat);
                        return html`<li><a href="${href}" class="${cls('tab', { 'bg-navy !text-white shadow-none': on })}" ${on ? raw('aria-current="page"') : ''}>${label}</a></li>`;
                    })}
                </ul>
                <div class="flex items-center gap-2">
                    ${u
                        ? html`<a href="/dompet" class="vote-chip min-h-9 px-3 text-[13px]" aria-label="Saldo ${u.balance} suara, buka Dompet Suara">${icon('ballot', 15)}<span data-balance>${angka(u.balance)}</span> suara</a>
                            <a href="/akun" class="hidden sm:block" aria-label="Akun saya">${avatar({ name: u.name, photo: u.hide_name ? null : u.avatar, size: 40 })}</a>`
                        : html`<a href="/masuk" class="btn btn-ghost hidden sm:inline-flex">Masuk</a><a href="/masuk" class="btn btn-dark">Daftar</a>`}
                </div>
            </nav>
        </div>
    </header>`;
}

export function footer() {
    const groups = {
        Produk: [['/event', 'Event Voting'], ['/toko', 'Dapatkan Suara'], ['/dompet', 'Dompet Suara']],
        Bantuan: [['/bantuan#cara-vote', 'Cara vote'], ['/bantuan#syarat', 'Syarat & ketentuan'], ['/bantuan#privasi', 'Kebijakan privasi']],
        'Untuk Panitia': [['/masuk', 'Masuk sebagai panitia']],
    };
    return html`<footer class="mt-16 bg-navy pb-24 text-white lg:pb-0">
        <div class="container-page py-14">
            <div class="grid gap-10 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                <div>
                    <img src="${img('byvote-logo-on-blue.svg')}" alt="by.vote" width="120" height="60" loading="lazy" class="h-14 w-auto">
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/80">Setiap pembelian kuota jadi suara untuk jagoanmu. Prototipe konsep, bukan layanan resmi.</p>
                </div>
                ${Object.entries(groups).map(([h, items]) => html`<div>
                    <h2 class="text-sm font-semibold">${h}</h2>
                    <ul class="mt-4 space-y-3 text-sm text-white/80">${items.map(([href, l]) => html`<li><a class="hover:text-white" href="${href}">${l}</a></li>`)}</ul>
                </div>`)}
            </div>
            <div class="mt-10 flex flex-col gap-2 border-t border-white/15 pt-6 text-xs text-white/70 sm:flex-row sm:justify-between">
                <p>© ${new Date().getFullYear()} by.vote</p><p>Harga dan kuota adalah contoh untuk prototipe.</p>
            </div>
        </div>
    </footer>`;
}

export function bottomNav(path) {
    const items = [
        ['/', 'Beranda', '/', 'illus/house.svg'],
        ['/event', 'Event', /^\/event/, 'illus/ticket.webp'],
        ['/toko', 'Toko', '/toko', 'illus/sim-card.webp'],
        ...(auth.user
            ? [['/dompet', 'Dompet', '/dompet', 'illus/ballot-box.webp'], ['/akun', 'Akun', '/akun', 'mascot/happy.svg?v=2']]
            : [['/masuk', 'Masuk', /^\/masuk/, 'mascot/wink.svg?v=2']]),
    ];
    return html`<nav class="bottom-nav fixed inset-x-0 bottom-0 z-40 px-4 pb-[calc(env(safe-area-inset-bottom)+12px)] lg:hidden" aria-label="Navigasi bawah">
        <ul class="mx-auto flex max-w-md items-center justify-between gap-1 rounded-full bg-navy p-2 shadow-[0_12px_32px_-8px_rgb(10_17_40/0.55)]">
            ${items.map(([href, label, pat, ic]) => {
                const on = isActive(path, pat);
                return html`<li class="${cls('flex', { 'flex-1': !on })}">
                    <a href="${href}" ${on ? raw('aria-current="page"') : raw(`aria-label="${label}"`)}
                       class="${cls('flex h-12 items-center justify-center rounded-full transition-all duration-300', on ? 'gap-2 bg-yellow pr-4 pl-2 text-sm font-bold text-navy' : 'w-full hover:bg-white/10')}">
                        <img src="${img(ic)}" alt="" width="30" height="30" class="${cls('size-[30px] object-contain', { 'rounded-[6px]': ic.startsWith('mascot') })}">
                        ${on ? html`<span>${label}</span>` : ''}
                    </a></li>`;
            })}
        </ul>
    </nav>`;
}

/** Dialog vote (diisi saat tombol Vote ditekan). */
export function voteDialog() {
    const balance = auth.user?.balance ?? 0;
    return html`<dialog id="vote-dialog" class="sheet" aria-labelledby="vote-title">
        <form class="p-6" data-vote-form ${balance < 1 ? raw('hidden') : ''}>
            <div class="flex items-start justify-between gap-4">
                <div><p class="text-sm text-ink-3">Kirim dukungan untuk</p><h2 id="vote-title" class="text-xl font-semibold" data-vote-name>Kandidat</h2></div>
                <button type="button" class="btn btn-ghost btn-icon -mt-2 -mr-2" data-dialog-close aria-label="Tutup">${icon('x')}</button>
            </div>
            <div class="mt-5 flex items-center justify-between rounded-card bg-cloud px-4 py-3 text-sm">
                <span class="text-ink-2">Saldo kamu</span><span class="font-bold tabular-nums"><span data-balance>${angka(balance)}</span> suara</span>
            </div>
            <label for="vote-amount" class="label mt-5">Jumlah suara</label>
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-outline btn-icon" data-step="-1" aria-label="Kurangi">${icon('minus')}</button>
                <input id="vote-amount" name="amount" type="number" inputmode="numeric" min="1" max="${Math.min(balance, 500)}" value="${Math.min(2, Math.max(1, balance))}" class="input text-center text-lg font-bold tabular-nums" data-amount required>
                <button type="button" class="btn btn-outline btn-icon" data-step="1" aria-label="Tambah">${icon('plus')}</button>
            </div>
            <div class="mt-3 grid grid-cols-4 gap-2">
                ${[2, 5, 10].map((n) => html`<button type="button" class="btn btn-outline btn-sm" data-preset="${n}">${n}</button>`)}
                <button type="button" class="btn btn-outline btn-sm" data-preset="max">Semua</button>
            </div>
            <label for="vote-message" class="label mt-5">Pesan dukungan <span class="font-normal text-ink-3">(opsional)</span></label>
            <textarea id="vote-message" name="message" maxlength="100" rows="2" class="input py-3" placeholder="Semangat, kamu pasti bisa!" data-message></textarea>
            <p class="mt-1 text-right text-xs text-ink-3"><span data-count>0</span>/100</p>
            <label class="mt-2 flex min-h-11 cursor-pointer items-center gap-3 text-sm"><input type="checkbox" name="anonymous" value="1" class="size-5 rounded-[4px] accent-blue">Sembunyikan nama saya di feed</label>
            <p class="field-error" data-vote-error hidden></p>
            <p class="mt-3 text-xs leading-relaxed text-ink-3">Suara yang sudah dikirim tidak bisa ditarik kembali.</p>
            <button type="submit" class="btn btn-primary btn-lg mt-4 w-full">Kirim Dukungan</button>
        </form>
        <div class="p-6" data-vote-empty ${balance >= 1 ? raw('hidden') : ''}>
            <div class="flex items-start justify-between gap-4">
                <h2 class="text-xl font-semibold">Suara kamu habis</h2>
                <button type="button" class="btn btn-ghost btn-icon -mt-2 -mr-2" data-dialog-close aria-label="Tutup">${icon('x')}</button>
            </div>
            <p class="mt-2 text-sm leading-relaxed text-ink-2">Ambil paket data atau ballot buat lanjut dukung. Setelah bayar, kamu langsung kembali ke kandidat ini.</p>
            <div class="mt-5 grid gap-3">
                <a href="/checkout/ballot-fan" class="btn btn-primary btn-lg w-full" data-return-link>Ballot Fan, 10 suara (Rp 9.000)</a>
                <a href="/checkout/paket-25gb" class="btn btn-outline btn-lg w-full" data-return-link>Paket 25GB, 5 suara (Rp 50.000)</a>
            </div>
        </div>
    </dialog>`;
}

export const globalDialogs = () => html`
    <dialog id="logout-dialog" class="modal" aria-labelledby="logout-title">
        <div class="rounded-card bg-white p-6 text-center">
            <img src="${img('mascot/sad.svg?v=2')}" alt="" width="88" height="88" class="mx-auto size-[88px] rounded-control">
            <h2 id="logout-title" class="mt-4 text-xl font-semibold">Yakin ingin keluar?</h2>
            <p class="mt-1 text-sm text-ink-2">Suaramu tetap aman di akun. Kamu bisa masuk lagi kapan saja.</p>
            <div class="mt-6 grid grid-cols-2 gap-2"><button type="button" class="btn btn-outline" data-logout-no>Batal</button><button type="button" class="btn btn-dark" data-logout-yes>Ya, keluar</button></div>
        </div>
    </dialog>
    <dialog id="confirm-dialog" class="modal" aria-labelledby="confirm-title">
        <div class="rounded-card bg-white p-6 text-center">
            <img src="${img('mascot/wow.svg?v=2')}" alt="" width="88" height="88" class="mx-auto size-[88px] rounded-control">
            <h2 id="confirm-title" class="mt-4 text-xl font-semibold">Yakin ingin menghapus?</h2>
            <p class="mt-1 text-sm text-ink-2" data-confirm-text></p>
            <div class="mt-6 grid grid-cols-2 gap-2"><button type="button" class="btn btn-outline" data-confirm-no>Batal</button><button type="button" class="btn btn-dark" data-confirm-yes>Ya, hapus</button></div>
        </div>
    </dialog>`;

/** Tata letak layar masuk: panel biru dengan foto di kiri, formulir di kanan. */
export const authShell = (inner) => html`<div class="grid min-h-dvh lg:grid-cols-[640px_1fr] lg:gap-0 lg:p-6">
    <aside class="relative hidden flex-col justify-between overflow-hidden rounded-card bg-gradient-to-t from-blue-deep via-[#0a8ccc] to-blue p-16 text-white lg:flex">
        <a href="/" class="enter w-fit" aria-label="by.vote, ke beranda"><img src="${img('byvote-logo-mono-white.svg')}" alt="by.vote" width="190" height="96" class="h-24 w-auto"></a>
        <div>
            <div class="flex items-end gap-3">
                ${[['p02', 'h-[190px] w-[150px]', '-3deg'], ['p07', 'h-[240px] w-[150px]', '0deg'], ['p06', 'h-[200px] w-[150px]', '3deg']].map(([p, size, rot], i) => html`
                    <img src="${img('people/' + p + '.webp')}" alt="" width="306" height="450" class="enter-pop ${size} rounded-card object-cover shadow-[0_20px_40px_-20px_rgb(10_17_40/0.6)]" style="--i:${i};--r:${rot}">`)}
            </div>
            <h2 class="enter mt-12 text-[3.25rem] leading-[1.1] font-medium tracking-[-0.02em]" style="--i:3">Satu nomor, <em>banyak</em> dukungan</h2>
            <p class="enter mt-5 max-w-md text-lg leading-relaxed text-white" style="--i:4">Masuk sekali, lalu setiap pembelianmu otomatis jadi suara untuk jagoanmu.</p>
        </div>
    </aside>
    <div class="flex flex-col px-4 py-6 sm:px-6 lg:justify-center lg:px-16">
        <a href="/" class="mb-10 w-fit lg:hidden" aria-label="by.vote, ke beranda"><img src="${img('byvote-logo-on-light.svg')}" alt="by.vote" width="88" height="44" class="h-11 w-auto"></a>
        <div class="enter mx-auto w-full max-w-[420px]" style="--i:1">${inner}</div>
    </div>
</div>`;

export const ADMIN_SECTIONS = {
    ringkasan: ['Ringkasan', 'home'],
    konversi: ['Aturan konversi', 'sliders'],
    moderasi: ['Moderasi pesan', 'message'],
    audit: ['Audit log', 'shield'],
    akun: ['Akun ditandai', 'eye-off'],
    event: ['Kelola event', 'calendar'],
};

/** Tata letak staf (admin/panitia): sidebar navy di kiri, konten di kanan. nav = [[href, label, icon, active, badge]] */
export function adminShell({ role = 'admin', eyebrow = 'Admin', title, nav, actions = '', body }) {
    const [moods, roleName, menuLabel] = role === 'panitia' ? [['happy', 'calm', 'wow'], 'Panitia event', 'PANITIA'] : [['cool', 'star', 'wink'], 'Super admin', 'ADMIN'];
    const mascot = moods[(auth.user?.id ?? 0) % moods.length];
    return html`<div class="min-h-dvh lg:grid lg:grid-cols-[272px_1fr]">
        <aside class="sticky top-0 z-30 flex flex-col bg-navy text-white lg:h-dvh">
            <div class="flex items-center justify-between gap-3 px-4 py-3 lg:block lg:px-6 lg:pt-8 lg:pb-0">
                <span class="block w-fit"><img src="${img('byvote-logo-on-blue.svg')}" alt="by.vote" width="150" height="76" class="h-10 w-auto lg:h-[76px]"></span>
                <span class="text-xs font-semibold tracking-[0.12em] text-white/60 lg:hidden">${menuLabel}</span>
            </div>
            <p class="mt-10 hidden px-6 text-xs font-semibold tracking-[0.12em] text-white/60 lg:block">${menuLabel}</p>
            <nav class="overflow-x-auto px-3 pb-3 [scrollbar-width:none] lg:mt-3 lg:flex-1 lg:overflow-visible lg:px-6 lg:pb-0" aria-label="Menu ${role}">
                <ul class="flex gap-1 lg:flex-col">
                    ${nav.map(([href, label, ic, active, badge]) => html`<li>
                        <a href="${href}" ${active ? raw('aria-current="page"') : ''} class="${cls('group flex min-h-11 items-center gap-3 rounded-control px-3.5 text-sm font-medium whitespace-nowrap transition-colors', active ? 'bg-navy-700 text-white' : 'text-white/75 hover:bg-white/5 hover:text-white')}">
                            ${icon(ic, 18, 'transition-transform group-hover:scale-110 ' + (active ? 'text-yellow' : ''))}
                            <span class="flex-1 truncate">${label}</span>
                            ${badge ? html`<span class="rounded-[4px] bg-pink-deep px-1.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">${badge}</span>` : ''}
                        </a></li>`)}
                </ul>
            </nav>
            <div class="m-6 hidden items-center gap-3 rounded-card bg-navy-700 p-3.5 lg:flex">
                <img src="${img('mascot/' + mascot + '.svg?v=2')}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-control">
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">${auth.user?.name}</span><span class="text-xs text-white/70">${roleName}</span></span>
                <button type="button" data-logout class="grid size-9 place-items-center rounded-control text-white/70 hover:bg-white/10 hover:text-white" aria-label="Keluar">${icon('logout', 16)}</button>
            </div>
            <button type="button" data-logout class="mx-4 mb-3 flex items-center gap-2 text-xs text-white/70 lg:hidden">${icon('logout', 14)}Keluar</button>
        </aside>
        <main id="konten" class="min-w-0 px-4 py-8 sm:px-8 lg:px-14 lg:py-12">
            <div class="mx-auto max-w-[1100px]">
                <div class="enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div><p class="text-sm text-ink-3">${eyebrow}</p><h1 class="mt-2 text-[2rem] leading-tight font-semibold tracking-[-0.02em] sm:text-[2.75rem]" data-words>${raw(title)}</h1></div>
                    ${actions ? html`<div class="flex flex-wrap items-center gap-2">${actions}</div>` : ''}
                </div>
                <div class="mt-8">${body}</div>
            </div>
        </main>
    </div>`;
}
