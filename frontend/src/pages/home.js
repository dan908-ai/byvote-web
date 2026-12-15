import { html, raw, cls } from '../lib/html.js';
import { api, auth } from '../lib/api.js';
import { angka, rupiah } from '../lib/format.js';
import { icon, img, avatar, supporterAvatar, candidatePhoto, eventCard, sectionHeading, faq } from '../components.js';

export default async function home() {
    const d = await api('/home');
    const { stats, leaders, feed, spotlight, events, ballots } = d;
    const spotName = d.spot_category || 'Klasemen';
    const spotUrl = spotlight ? '/event/' + spotlight.slug : '/event';
    const maxV = Math.max(1, ...leaders.map((c) => c.votes));
    const sumV = Math.max(1, leaders.reduce((a, c) => a + c.votes, 0));
    const u = auth.user;

    const out = html`
    <section class="px-4 pt-24 md:hidden">
        <div class="relative overflow-hidden rounded-card bg-gradient-to-b from-blue to-blue-deep p-5 pb-6 text-white">
            <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" class="drift absolute -top-4 -right-10 w-40 opacity-50" aria-hidden="true">
            <p class="enter relative inline-flex items-center gap-1.5 rounded-control bg-yellow px-2.5 py-1 text-[11px] font-semibold text-navy">${icon('gift', 12)}Nomor baru? 2 suara gratis</p>
            <h1 class="enter-rise relative mt-4 text-[40px] leading-[1.05] font-semibold tracking-[-0.03em]">Beli kuota, dapat <em>suara</em>, dukung jagoanmu</h1>
            <p class="enter-rise relative mt-3 text-sm leading-relaxed">Kuota yang kamu beli kini ikut jadi suara. Minimal 2 suara di setiap transaksi.</p>
            <div class="enter relative mt-5 grid grid-cols-2 gap-2.5" style="--i:3">
                <a href="/event?status=buka" class="btn btn-primary btn-lg px-3 text-[15px]">Mulai vote</a>
                <a href="/toko" class="btn btn-lg bg-white px-3 text-[15px] text-navy">Dapatkan suara</a>
            </div>
            <div class="enter relative mt-5 flex items-center gap-2.5 text-[13px]" style="--i:4">
                <div class="flex -space-x-2">${['p01', 'p09', 'p05', 'p12'].map((p) => html`<img src="${img('people/thumb/' + p + '.webp')}" alt="" width="28" height="28" class="size-7 rounded-control border-2 border-blue object-cover">`)}</div>
                <span><b data-count-up="${stats.supporters}">${angka(stats.supporters)}</b> pendukung aktif</span>
            </div>
        </div>
        ${u
            ? html`<a href="/dompet" class="enter mt-3 flex items-center gap-3 rounded-card bg-navy p-4 text-white" style="--i:5">
                <span class="grid size-10 place-items-center rounded-control bg-yellow text-navy">${icon('wallet', 18)}</span>
                <span class="flex-1"><span class="block text-xs text-white/75">Dompet Suara</span><span class="text-xl font-bold">${angka(u.balance)} suara</span></span>
                <span class="btn btn-primary btn-sm">Pakai</span></a>`
            : html`<a href="/masuk" class="enter mt-3 flex items-center gap-3 rounded-card bg-navy p-4 text-white" style="--i:5">
                <span class="grid size-10 place-items-center rounded-control bg-yellow text-navy">${icon('gift', 18)}</span>
                <span class="flex-1"><span class="block text-xs text-white/75">Pengguna baru</span><span class="text-lg font-bold">+2 suara sambutan</span></span>
                <span class="btn btn-primary btn-sm">Klaim</span></a>`}
    </section>

    <section class="relative hidden overflow-hidden bg-[#7fd0f5] pt-32 sm:pt-[164px] md:block lg:h-[940px]">
        <img src="${img('illus/sky.webp')}" alt="" width="1440" height="900" fetchpriority="high" class="absolute inset-0 size-full object-cover object-top">
        <div class="absolute inset-x-0 top-0 h-[620px] bg-gradient-to-b from-[#0b8fd3]/55 via-[#1aa3e2]/25 to-transparent" aria-hidden="true"></div>
        <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" class="drift pointer-events-none absolute top-[190px] -left-16 hidden w-[300px] opacity-90 md:block" aria-hidden="true">
        <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" class="drift pointer-events-none absolute top-[200px] -right-20 hidden w-[240px] opacity-90 md:block" style="animation-delay:-6s" aria-hidden="true">
        <img src="${img('illus/star.webp')}" alt="" width="110" height="110" class="enter-pop pointer-events-none absolute top-[470px] right-[calc(50%-570px)] hidden w-[66px] lg:block" style="--i:2" aria-hidden="true">
        <div class="container-page relative text-center text-white">
            <p class="enter inline-flex items-center gap-2 rounded-control bg-white px-3 py-1.5 text-xs font-semibold text-navy shadow-sm sm:text-[13px]" style="--i:0">
                <span class="spin-slow grid size-6 place-items-center rounded-full bg-yellow">${icon('sparkle', 13)}</span>2 suara gratis untuk pengguna baru
            </p>
            <h1 class="h-display enter-rise mx-auto mt-6 max-w-[760px] [text-shadow:0_2px_24px_rgb(0_80_140/0.22)]">Beli Kuota, Dapat <em>Suara</em>, Dukung <em>Jagoanmu</em></h1>
            <p class="enter-rise mx-auto mt-5 max-w-[640px] text-base leading-relaxed text-white sm:text-lg">Kuota yang memang kamu beli kini ikut jadi suara. Satu transaksi, minimal 2 suara, dan kamu bisa lihat jagoanmu naik secara live.</p>
            <div class="enter mt-8 flex flex-col justify-center gap-3 sm:flex-row" style="--i:3">
                <a href="/event?status=buka" class="btn btn-primary btn-lg">Mulai Vote</a>
                <a href="/toko" class="btn btn-lg border border-white bg-white text-navy hover:bg-cloud">Dapatkan Suara</a>
            </div>
        </div>
        <div class="relative mx-auto mt-14 flex max-w-[936px] items-start justify-center gap-7 px-4">
            <div class="enter relative mt-[110px] hidden w-[280px] shrink-0 text-left lg:block" style="--i:5">
                <img src="${img('illus/heart.webp')}" alt="" width="120" height="110" class="float absolute -top-[106px] -left-6 w-[94px]" style="--r:-6deg" aria-hidden="true">
                <img src="${img('illus/ballot-box.webp')}" alt="" width="238" height="233" class="float absolute top-[20px] -left-[210px] w-[237px]" style="--d:-2s" aria-hidden="true">
                <div class="relative rounded-card bg-white p-[18px] pb-6 shadow-[0_24px_48px_-24px_rgb(10_17_40/0.35)]" data-grow>
                    <div class="flex items-center justify-between"><p class="text-[15px] font-medium">${spotName}</p><span class="badge badge-live badge-dot">LIVE</span></div>
                    <ul class="mt-4 space-y-3">${leaders.slice(0, 3).map((c, i) => html`
                        <li class="flex items-center gap-2.5">
                            <span class="grid size-8 place-items-center rounded-control ${i === 0 ? 'bg-yellow-50 text-[#8a6d00]' : 'bg-blue-50 text-blue-deep'}">${icon(i === 0 ? 'trophy' : 'flame', 15)}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex justify-between text-[13px]"><span class="truncate font-medium">${c.name}</span><span class="tabular-nums text-ink-3">${angka(c.votes)}</span></div>
                                <div class="progress mt-1"><span style="width: ${Math.round(c.votes / maxV * 100)}%" class="${cls({ '!bg-yellow': i === 0 })}"></span></div>
                            </div>
                        </li>`)}</ul>
                </div>
            </div>
            <div class="enter w-[300px] shrink-0 rounded-t-[28px] border-[10px] border-b-0 border-navy bg-white p-[14px] pt-5 pb-6 text-left shadow-2xl sm:w-[320px]" style="--i:4">
                <div class="flex items-center gap-3">
                    ${avatar({ name: 'Raka', src: img('people/thumb/p08.webp'), size: 40 })}
                    <div class="flex-1"><p class="text-sm font-semibold">Hai, Raka</p><p class="text-xs text-ink-3">Siap dukung jagoanmu?</p></div>
                    <span class="grid size-9 place-items-center rounded-control bg-cloud">${icon('sparkle', 16)}</span>
                </div>
                <div class="relative mt-3 overflow-hidden rounded-card bg-gradient-to-br from-blue-deep to-[#0b5f99] p-4 text-white">
                    <img src="${img('illus/ballot-box.webp')}" alt="" width="238" height="233" class="float absolute -right-2 -bottom-3 w-[120px]" style="--d:-1s">
                    <p class="text-xs font-medium text-white/85">Dompet Suara</p>
                    <p class="mt-1 text-[40px] leading-none font-semibold"><span data-count-up="24">24</span> <span class="text-sm font-medium">suara</span></p>
                    <div class="mt-3 flex gap-1.5"><span class="rounded-control bg-yellow px-3 py-1.5 text-xs font-semibold text-navy">Pakai</span><span class="rounded-control bg-white/20 px-3 py-1.5 text-xs font-semibold">+ Tambah</span></div>
                </div>
                <p class="mt-3 text-sm font-semibold">Klasemen live</p>
                <ul class="mt-2 space-y-3">${leaders.slice(0, 3).map((c, i) => html`
                    <li class="flex items-center gap-3 rounded-control bg-cloud px-2.5 py-2 text-[13px]">
                        <span class="w-3 font-semibold text-ink-3">${i + 1}</span>
                        <span class="size-8 overflow-hidden rounded-control">${candidatePhoto(c, { thumb: true, extra: 'text-[10px]' })}</span>
                        <span class="flex-1 truncate font-medium">${c.name}</span><span class="tabular-nums">${angka(c.votes)}</span>
                    </li>`)}</ul>
            </div>
            <div class="enter relative mt-10 hidden w-[280px] shrink-0 text-left lg:block" style="--i:6">
                <img src="${img('illus/sim-card.webp')}" alt="" width="152" height="172" class="float absolute -top-16 -right-[190px] w-[151px]" style="--r:12deg;--d:-3s" aria-hidden="true">
                <div class="card relative p-[18px]">
                    <div class="flex items-center justify-between"><p class="text-[15px] font-medium">Vote masuk</p><a href="${spotUrl}" class="text-xs font-semibold text-blue-deep">Lihat semua</a></div>
                    <ul class="mt-3 space-y-3">${feed.map((v, i) => html`
                        <li class="enter-pop flex items-center gap-2.5" style="--i:${i + 4}">
                            ${supporterAvatar(v.supporter, 32)}
                            <div class="min-w-0 flex-1 text-[13px]"><p class="truncate font-medium">${v.supporter.name}</p><p class="truncate text-ink-3">untuk ${v.candidate?.name}</p></div>
                            <span class="vote-chip px-2.5 py-1.5 text-sm">${icon('ballot', 14)}+${v.amount}</span>
                        </li>`)}</ul>
                </div>
            </div>
        </div>
    </section>

    <section class="container-page py-20 sm:py-[120px]">
        <div class="flex items-start justify-between gap-6">
            <p class="eyebrow">Kenapa by.vote</p>
            <div class="hidden max-w-[234px] text-right text-xs leading-relaxed text-ink-3 sm:block"><p class="font-semibold text-navy">© 2026</p><p class="mt-1">Dukungan yang tercatat, bukan sekadar like</p></div>
        </div>
        <p class="mt-8 max-w-[1100px] text-2xl leading-snug font-semibold tracking-[-0.02em] sm:text-[2.5rem] sm:leading-[1.2]">
            Kamu tetap beli kuota seperti biasa. Bedanya, sekarang pembelianmu ikut menentukan siapa juaranya.
            <span class="text-ink-3">Setiap suara tercatat dan bisa kamu pantau langsung.</span>
        </p>
        <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-[392px_1fr_360px]">
            <div class="lift relative min-h-[300px] overflow-hidden rounded-card bg-blue md:min-h-[340px]" data-reveal style="--i:0">
                <img src="${img('people/p01.webp')}" alt="Pendukung tersenyum" width="306" height="450" loading="lazy" class="zoom absolute inset-0 size-full object-cover">
                <div class="absolute inset-x-4 bottom-4 rounded-card bg-white p-4">
                    <p class="text-[28px] leading-tight font-bold"><span data-count-up="${stats.events}">${stats.events}</span> event</p>
                    <p class="mt-1 text-sm text-ink-2">sedang buka voting. Jagoanmu menunggu.</p>
                </div>
            </div>
            <div class="lift flex min-h-[220px] flex-col justify-between gap-6 rounded-card bg-cloud p-6 md:min-h-[340px]" data-reveal style="--i:1">
                <div><p class="text-sm text-ink-2">Pendukung aktif</p><p class="mt-1 text-[44px] leading-none font-bold tracking-tight tabular-nums" data-count-up="${stats.supporters}">${angka(stats.supporters)}</p></div>
                <div>
                    <div class="flex -space-x-2.5">${['p01', 'p09', 'p05', 'p12'].map((p) => html`<img src="${img('people/thumb/' + p + '.webp')}" alt="" width="40" height="40" loading="lazy" class="size-10 rounded-control border-2 border-cloud object-cover">`)}</div>
                    <blockquote class="mt-3 text-base leading-relaxed font-medium">“Seru banget, beli kuota sekalian bikin tim sekolahku juara.”</blockquote>
                </div>
            </div>
            <div class="grid gap-5 md:col-span-2 lg:col-span-1" data-reveal style="--i:2">
                <a href="/event" class="lift group flex min-h-[242px] flex-col justify-between rounded-card bg-navy p-6 text-white">
                    <div class="flex items-center justify-between">
                        <img src="${img('byvote-logo-on-blue.svg')}" alt="" width="80" height="40" loading="lazy" class="h-[34px] w-auto">
                        <span class="grid size-8 place-items-center rounded-control bg-white/10 transition-transform duration-300 group-hover:rotate-45"></span>
                    </div>
                    <div class="flex items-end justify-between">
                        <div><p class="text-xs text-white/75">Suara tersalurkan</p><p class="text-[44px] leading-none font-bold tabular-nums" data-count-up="${stats.votes}">${angka(stats.votes)}</p></div>
                        <span class="inline-flex items-center gap-1 rounded-control bg-success px-2.5 py-1 text-xs font-semibold">${icon('chevron-up', 12)} live</span>
                    </div>
                </a>
                <div class="flex items-center justify-between gap-4 rounded-card bg-yellow px-5 py-4">
                    <div><p class="text-xs font-medium">Ballot mulai</p><p class="text-2xl font-bold">Rp 2.000</p></div>
                    <a href="/toko?tab=ballot" class="btn btn-dark btn-sm">Beli Ballot</a>
                </div>
            </div>
        </div>
    </section>

    <section class="container-page grid items-center gap-14 pb-20 sm:pb-[120px] lg:grid-cols-[522px_1fr] lg:gap-16">
        <div data-reveal="left">
            <p class="eyebrow">Fitur Utama</p>
            <h2 class="h-section mt-4">Dukung tanpa ribet, pantau <em>tanpa ragu</em></h2>
            <ul class="mt-5">${[
                ['wallet', 'Semua suara di satu dompet', 'Dari kartu, paket, atau ballot. Pakai kapan saja dalam 90 hari.', true],
                ['signal', 'Lihat jagoanmu naik, live', 'Klasemen dan pesan dukungan berganti otomatis tiap 10 detik.', false],
                ['shield', 'Adil untuk semua', 'Masuk pakai OTP, ada batas harian, dan setiap suara tercatat.', false],
            ].map(([ic, t, desc, on]) => html`
                <li class="group flex gap-4 border-b border-line py-5 last:border-0">
                    <span class="${cls('grid size-10 shrink-0 place-items-center rounded-full transition-colors duration-300', on ? 'bg-blue text-white' : 'bg-blue-50 text-blue-deep group-hover:bg-blue group-hover:text-white')}">${icon(ic, 18)}</span>
                    <div><h3 class="text-base font-semibold">${t}</h3><p class="mt-1.5 text-sm leading-relaxed text-ink-2">${desc}</p></div>
                </li>`)}</ul>
            <a href="/event" class="btn btn-dark btn-lg mt-6">Jelajahi Event</a>
        </div>
        <div class="relative" data-reveal="right">
            <div class="rounded-card border-[6px] border-blue bg-gradient-to-b from-[#9fdcf7] to-[#e2f5fd] p-6 sm:p-12">
                <div class="rounded-card bg-white p-5 shadow-[0_24px_48px_-24px_rgb(10_17_40/0.35)] sm:p-6" data-grow>
                    <div class="flex items-start justify-between">
                        <div><p class="eyebrow text-xs">Klasemen</p><p class="mt-1 text-xl font-semibold">${spotName}</p></div>
                        <span class="badge badge-live badge-dot">LIVE</span>
                    </div>
                    <ol class="mt-4 space-y-2">${leaders.map((c, i) => {
                        const pct = Math.round(c.votes / sumV * 100);
                        return html`<li class="${cls('flex items-center gap-3 rounded-control px-3 py-2.5', { 'border border-yellow bg-yellow-50': i === 0 })}">
                            <span class="${cls('grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold', { 'bg-yellow': i === 0, 'bg-cloud text-ink-2': i === 1, 'bg-[#ffe3cc] text-[#8a4a00]': i === 2, 'bg-cloud text-ink-3': i > 2 })}">${i + 1}</span>
                            <span class="size-8 shrink-0 overflow-hidden rounded-control">${candidatePhoto(c, { thumb: true, extra: 'text-[10px]' })}</span>
                            <div class="min-w-0 flex-1"><p class="truncate text-[13px] font-semibold">${c.name}</p><p class="truncate text-[11px] text-ink-3">${c.origin}</p></div>
                            <div class="hidden w-[120px] sm:block">
                                <div class="flex justify-between text-[11px]"><span class="font-semibold tabular-nums">${angka(c.votes)} suara</span><span class="text-ink-3">${pct}%</span></div>
                                <div class="progress mt-1"><span style="width: ${pct}%" class="${cls({ '!bg-yellow': i === 0 })}"></span></div>
                            </div>
                        </li>`;
                    })}</ol>
                    <div class="mt-4 flex items-center justify-between text-xs">
                        <span class="text-ink-3">Diperbarui live</span>
                        ${spotlight ? html`<a href="${spotUrl}" class="inline-flex items-center gap-1 font-semibold">Lihat semua</a>` : ''}
                    </div>
                </div>
            </div>
            <div class="float absolute -bottom-6 -left-4 rounded-card border-2 border-yellow bg-white px-4 py-3 shadow-xl sm:-left-12" style="--d:-1.5s">
                <p class="text-xs text-ink-3">Minggu ini</p><p class="text-[28px] leading-tight font-bold">+<span data-count-up="35">35</span>%</p><p class="text-xs text-ink-2">suara masuk</p>
            </div>
        </div>
    </section>

    <div class="band" aria-hidden="true">${[false, true].map((rev) => html`
        <div class="${cls('scroll-drift', { 'mt-3 opacity-40': rev })}"><div class="${cls('band-track', { 'is-rev': rev })}">
            ${[0, 1].map(() => raw('<span>Beli kuota</span><span class="dot"></span><span>Dapat <em>suara</em></span><span class="dot"></span><span>Dukung jagoanmu</span><span class="dot"></span><span>Pantau live</span><span class="dot"></span>'))}
        </div></div>`)}</div>

    <section class="bg-cloud py-20 sm:py-[120px]">
        <div class="container-page">
            <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end" data-reveal>
                ${sectionHeading({ eyebrow: 'Sedang Berlangsung', title: 'Arena yang lagi <em>seru</em>', lead: 'Voting ditutup sesuai jadwal. Jangan sampai jagoanmu tertinggal.' })}
                <a href="/event" class="btn btn-outline shrink-0">Lihat semua event</a>
            </div>
            <div class="-mx-4 mt-10 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] md:mx-0 md:mt-12 md:grid md:grid-cols-2 md:gap-5 md:overflow-visible md:px-0 lg:grid-cols-3">
                ${events.map((e, i) => html`<div class="w-[85%] shrink-0 snap-start md:w-auto" data-reveal style="--i:${i}">${eventCard(e)}</div>`)}
            </div>
        </div>
    </section>

    <section id="cara-kerja" class="container-page scroll-mt-24 py-20 sm:py-[120px]">
        ${sectionHeading({ eyebrow: 'Cara Kerja', title: 'Tiga langkah ke <em>suara pertamamu</em>', lead: 'Tidak perlu daftar panjang. Cukup nomor HP-mu.', center: true, attrs: 'data-reveal' })}
        <ol class="mt-12 grid gap-5 md:grid-cols-3">${[
            ['sim-card', 152, 172, 'w-[118px]', 'Beli kartu, paket, atau ballot', 'Minimal 2 suara di setiap transaksi.'],
            ['ticket', 230, 130, 'w-[168px] -rotate-90', 'Suara langsung masuk dompet', 'Pakai sekarang atau simpan sampai 90 hari.'],
            ['trophy', 160, 180, 'w-[120px]', 'Dukung dan pantau live', 'Kirim suara plus pesan semangat, lalu lihat klasemen bergerak.'],
        ].map(([pic, w, h, c, t, desc], i) => html`
            <li class="lift group rounded-card bg-cloud p-4" data-reveal style="--i:${i}">
                <div class="grid h-[200px] place-items-center overflow-hidden rounded-card bg-gradient-to-b from-[#2fb5ec] to-[#c9eefc]">
                    <img src="${img('illus/' + pic + '.webp')}" alt="" width="${w}" height="${h}" loading="lazy" class="${c} transition-transform duration-500 group-hover:-translate-y-2 group-hover:scale-105">
                </div>
                <div class="px-2 pt-[18px] pb-2">
                    <span class="inline-flex rounded-control bg-navy px-2.5 py-1 text-xs font-semibold text-white">Langkah 0${i + 1}</span>
                    <h3 class="mt-2 text-lg font-semibold">${t}</h3><p class="mt-1.5 text-sm leading-relaxed text-ink-2">${desc}</p>
                </div>
            </li>`)}</ol>
    </section>

    <section class="pb-20 sm:pb-[120px]">
        <div class="container-page">
            <div class="flex flex-col gap-6 rounded-card bg-navy p-6 text-white sm:px-12 sm:py-9 lg:flex-row lg:items-center" data-reveal="zoom">
                <div class="lg:max-w-[507px]">
                    <h2 class="text-[2rem] leading-tight font-semibold tracking-tight sm:text-[2.5rem]">Cuma mau <em>vote</em>?</h2>
                    <p class="mt-2 text-base leading-relaxed text-white/80">Ballot mulai Rp 2.000 langsung jadi 2 suara. Pas untuk dukungan menit terakhir.</p>
                </div>
                <div class="grid flex-1 grid-cols-2 gap-2.5 sm:grid-cols-4">${ballots.map((b) => html`
                    <a href="/checkout/${b.slug}" class="${cls('rounded-card px-3 py-3 text-center transition-transform duration-200 hover:-translate-y-1', b.is_featured ? 'bg-yellow text-navy' : 'bg-navy-700 hover:bg-navy-600')}">
                        <span class="block text-2xl font-bold">${b.vote_reward}</span><span class="${cls('block text-xs', { 'text-white/75': !b.is_featured })}">${rupiah(b.price)}</span>
                    </a>`)}</div>
                <a href="/toko?tab=ballot" class="btn btn-primary btn-lg shrink-0">Beli Ballot</a>
            </div>
        </div>
    </section>

    <section class="container-page py-20 sm:py-[120px]" data-carousel>
        <div class="flex items-end justify-between gap-6" data-reveal>
            <div><p class="eyebrow">Kata Pendukung</p><h2 class="h-section mt-4">Cerita dari <em>para pendukung</em></h2></div>
            <div class="hidden gap-2 sm:flex">
                <button type="button" class="btn btn-outline btn-icon size-[52px]" data-carousel-prev aria-label="Cerita sebelumnya">${icon('chevron-left', 20)}</button>
                <button type="button" class="btn btn-dark btn-icon size-[52px]" data-carousel-next aria-label="Cerita berikutnya">${icon('chevron-right', 20)}</button>
            </div>
        </div>
        <div class="-mx-4 mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0" data-carousel-track>${[
            ['p09', '“Beli kuota sekalian dukung paskibra sekolahku. Lihat timku naik ke peringkat 1 itu seru banget!”', 'Raka Pratama', 'Pendukung Tim Garuda'],
            ['p04', '“Beli ballot buat dukung anak saya gampang. Bayar pakai e-wallet, suaranya langsung masuk.”', 'Bu Sari', 'Top Supporter'],
            ['p12', '“Rekap suara per jam dan ekspor CSV bikin laporan ke sekolah cepat dan transparan.”', 'Dimas Arya', 'Panitia Festival Band'],
        ].map(([p, q, n, role], i) => html`
            <figure class="lift flex w-[88%] shrink-0 snap-start gap-5 rounded-card bg-cloud p-5 sm:w-[calc(50%-10px)]" data-reveal style="--i:${i}">
                <div class="flex flex-1 flex-col">
                    <span class="text-5xl leading-none font-extrabold text-blue-deep" aria-hidden="true">“</span>
                    <blockquote class="mt-auto pt-8 text-base leading-relaxed font-medium">${q}</blockquote>
                    <figcaption class="mt-4"><p class="text-sm font-semibold">${n}</p><p class="text-xs text-ink-3">${role}</p></figcaption>
                </div>
                <img src="${img('people/' + p + '.webp')}" alt="Foto ${n}" width="306" height="450" loading="lazy" class="hidden h-[192px] w-[168px] shrink-0 rounded-card object-cover sm:block">
            </figure>`)}</div>
    </section>

    <section class="container-page grid gap-10 pb-20 sm:pb-[120px] lg:grid-cols-2 lg:gap-16">
        <div data-reveal="left">
            <p class="eyebrow">FAQ</p><h2 class="h-section mt-4">Pertanyaan yang <em>sering ditanya</em></h2>
            <p class="lead mt-4">Jawaban singkat untuk yang paling sering ditanya.</p>
            <a href="/bantuan" class="btn btn-outline mt-6">Pusat Bantuan</a>
        </div>
        <div data-reveal="right">${faq()}</div>
    </section>

    <section class="container-page">
        <div class="relative overflow-hidden rounded-card bg-gradient-to-b from-[#0a9ee0] to-[#5cc6f2] px-6 py-16 text-center text-white sm:py-[72px]" data-reveal="zoom">
            <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" loading="lazy" class="drift absolute top-[140px] -left-10 hidden w-[308px] lg:block" aria-hidden="true">
            <img src="${img('illus/cloud.webp')}" alt="" width="220" height="120" loading="lazy" class="drift absolute -top-8 right-[-96px] hidden w-[264px] lg:block" style="animation-delay:-7s" aria-hidden="true">
            <img src="${img('illus/star.webp')}" alt="" width="110" height="110" loading="lazy" class="spin-slow absolute top-10 left-20 hidden w-[77px] lg:block" aria-hidden="true">
            <img src="${img('illus/ballot-box.webp')}" alt="" width="238" height="233" loading="lazy" class="float absolute right-[-16px] bottom-[-8px] hidden w-[216px] lg:block" aria-hidden="true">
            <h2 class="h-section relative mx-auto max-w-[520px] sm:text-[3.25rem]">Jagoanmu butuh <em>suaramu</em> hari ini.</h2>
            <p class="relative mt-5 text-lg text-white">Pengguna baru? Ada 2 suara gratis untuk mulai.</p>
            <div class="relative mt-5 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="/event?status=buka" class="btn btn-primary btn-lg">Mulai Vote</a>
                <a href="#cara-kerja" class="btn btn-lg border border-white bg-white text-navy hover:bg-cloud">Lihat Cara Kerja</a>
            </div>
        </div>
    </section>`;

    return { title: null, html: out, overlayNav: true, bodyClass: 'bg-white' };
}
