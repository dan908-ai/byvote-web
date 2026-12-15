/* Template HTML kecil tanpa framework: semua nilai di-escape kecuali yang dibungkus raw(). */

class Raw {
    constructor(v) { this.v = String(v); }
    toString() { return this.v; }
}

export const raw = (v) => new Raw(v ?? '');

const ESC = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
export const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ESC[c]);

function piece(v) {
    if (v === null || v === undefined || v === false || v === true) return '';
    if (v instanceof Raw) return v.v;
    if (Array.isArray(v)) return v.map(piece).join('');
    return esc(v);
}

/** html`<p>${nama}</p>` -> Raw (aman dari XSS). Array digabung, false/null diabaikan. */
export function html(strings, ...values) {
    let out = strings[0];
    values.forEach((v, i) => { out += piece(v) + strings[i + 1]; });
    return new Raw(out);
}

/** Gabung kelas bersyarat: cls('a', { b: true, c: false }) -> "a b" */
export function cls(...parts) {
    const out = [];
    parts.forEach((p) => {
        if (!p) return;
        if (typeof p === 'string') out.push(p);
        else Object.entries(p).forEach(([k, on]) => { if (on) out.push(k); });
    });
    return out.join(' ');
}
