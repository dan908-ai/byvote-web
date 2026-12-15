/* Klien API: semua data diambil dari backend terpisah (VITE_API_URL) dengan token Bearer. */

const BASE = (import.meta.env.VITE_API_URL || 'http://localhost:8000').replace(/\/$/, '');
const KEY = 'byvote_token';

export const auth = {
    get token() { return localStorage.getItem(KEY); },
    set token(v) { v ? localStorage.setItem(KEY, v) : localStorage.removeItem(KEY); },
    user: null,
};

export class ApiError extends Error {
    constructor(status, data) {
        super(data?.message || 'Terjadi kesalahan. Coba lagi.');
        this.status = status;
        this.data = data || {};
        this.errors = data?.errors || {};
    }
    /** Pesan pertama untuk field tertentu (validasi Laravel) */
    field(name) { return this.errors[name]?.[0] || null; }
}

export async function api(path, { method = 'GET', body, query, raw } = {}) {
    const url = new URL(BASE + '/api' + path);
    if (query) Object.entries(query).forEach(([k, v]) => { if (v !== null && v !== undefined && v !== '') url.searchParams.set(k, v); });

    const headers = { Accept: 'application/json' };
    if (auth.token) headers.Authorization = 'Bearer ' + auth.token;
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    let res;
    try {
        res = await fetch(url, { method, headers, body: body !== undefined ? JSON.stringify(body) : undefined });
    } catch (_) {
        throw new ApiError(0, { message: 'Tidak bisa terhubung ke server. Periksa koneksi internet kamu.' });
    }

    if (raw && res.ok) return res;
    const data = res.status === 204 ? null : await res.json().catch(() => null);

    if (res.status === 401 && auth.token) {
        auth.token = null;
        auth.user = null;
    }
    if (!res.ok) throw new ApiError(res.status, data);
    return data;
}

/** Ambil profil pengguna yang sedang masuk (atau null). */
export async function loadMe() {
    if (!auth.token) { auth.user = null; return null; }
    try {
        auth.user = (await api('/me')).user;
    } catch (e) {
        if (e.status === 401) auth.user = null;
    }
    return auth.user;
}

export const isStaff = (u = auth.user) => !!u && (u.role === 'admin' || u.role === 'panitia');
export const homeOf = (u = auth.user) => (u?.role === 'admin' ? '/admin' : u?.role === 'panitia' ? '/panitia' : '/dompet');
