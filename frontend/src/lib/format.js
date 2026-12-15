/* Format angka dan tanggal gaya Indonesia (setara helper PHP di versi lama). */

const nf = new Intl.NumberFormat('id-ID');
export const angka = (n) => nf.format(Math.round(Number(n) || 0));
export const rupiah = (n) => 'Rp ' + angka(n);

export function angkaRingkas(n) {
    n = Number(n) || 0;
    const trim = (x) => x.toFixed(1).replace('.', ',').replace(/,0$/, '');
    if (n >= 1_000_000) return trim(n / 1_000_000) + ' jt';
    if (n >= 10_000) return trim(n / 1_000) + ' rb';
    return angka(n);
}

export const pad2 = (n) => String(n).padStart(2, '0');

const d = (v) => (v instanceof Date ? v : new Date(v));
const fmt = (opts) => new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', ...opts });

/** "15 Des 2026" */
export const tglPendek = (v) => fmt({ day: 'numeric', month: 'short', year: 'numeric' }).format(d(v)).replace('.', '');
/** "15 Desember 2026, 14.00" */
export const tglPanjangJam = (v) => fmt({ day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(d(v)).replace(' pukul', ',');
export const tglPanjang = (v) => fmt({ day: 'numeric', month: 'long', year: 'numeric' }).format(d(v));
/** "15 Des 2026 14.00" untuk riwayat */
export const tglJam = (v) => tglPendek(v) + ', ' + fmt({ hour: '2-digit', minute: '2-digit' }).format(d(v));
export const jam = (v) => fmt({ hour: '2-digit', minute: '2-digit' }).format(d(v));
export const tglBulan = (v) => fmt({ day: 'numeric', month: 'short' }).format(d(v)).replace('.', '');

/** Periode event: "3–20 Des 2026" atau "28 Nov – 5 Des 2026" */
export function periode(start, end) {
    const s = d(start); const e = d(end);
    const sm = fmt({ month: 'numeric', year: 'numeric' }).format(s);
    const em = fmt({ month: 'numeric', year: 'numeric' }).format(e);
    if (sm === em) return fmt({ day: 'numeric' }).format(s) + '–' + tglPendek(e);
    return tglBulan(s) + ' – ' + tglPendek(e);
}

const rtf = new Intl.RelativeTimeFormat('id', { numeric: 'auto' });
/** "5 menit yang lalu" */
export function sejak(v) {
    const sec = Math.round((d(v) - Date.now()) / 1000);
    const abs = Math.abs(sec);
    if (abs < 45) return rtf.format(Math.round(sec), 'second').replace('dalam 0 detik', 'baru saja').replace('0 detik yang lalu', 'baru saja');
    if (abs < 3600) return rtf.format(Math.round(sec / 60), 'minute');
    if (abs < 86400) return rtf.format(Math.round(sec / 3600), 'hour');
    if (abs < 86400 * 30) return rtf.format(Math.round(sec / 86400), 'day');
    if (abs < 86400 * 365) return rtf.format(Math.round(sec / (86400 * 30)), 'month');
    return rtf.format(Math.round(sec / (86400 * 365)), 'year');
}

/** Sisa waktu singkat: "6h 4j" */
export function sisa(v) {
    let s = Math.max(0, Math.round((d(v) - Date.now()) / 1000));
    const parts = [[86400, 'h'], [3600, 'j'], [60, 'm']];
    const out = [];
    for (const [k, l] of parts) {
        const n = Math.floor(s / k);
        if (n > 0 || out.length) { if (n > 0) out.push(n + l); s -= n * k; }
        if (out.length === 2) break;
    }
    return out.length ? out.join(' ') : 'sebentar lagi';
}

export function statusEvent(e) {
    const now = Date.now();
    if (new Date(e.start_at) > now) return 'segera';
    return new Date(e.end_at) <= now ? 'selesai' : 'buka';
}
export const STATUS_LABEL = { buka: 'Buka', segera: 'Segera', selesai: 'Selesai' };

/** Untuk <input type=datetime-local> dalam WIB */
export function toLocalInput(v) {
    if (!v) return '';
    const p = Object.fromEntries(fmt({ year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(d(v)).map((x) => [x.type, x.value]));
    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`;
}
