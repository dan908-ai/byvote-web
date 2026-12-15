/* Daftar rute frontend (URL sama dengan versi monolit). */
import home from './pages/home.js';
import { eventsIndex, eventShow, candidateShow } from './pages/events.js';
import { shop, checkout, orderShow } from './pages/shop.js';
import { wallet, account } from './pages/account.js';
import { login, verify } from './pages/auth.js';
import help from './pages/help.js';
import panitia from './pages/panitia.js';
import { adminSection, productForm, eventForm } from './pages/admin.js';

const r = (pattern, page, opts = {}) => ({ re: new RegExp('^' + pattern + '$'), page, ...opts });

export const routes = [
    r('/', home),
    r('/event', eventsIndex),
    r('/event/(?<slug>[\\w-]+)', eventShow),
    r('/event/(?<slug>[\\w-]+)/kandidat/(?<id>\\d+)', candidateShow),
    r('/toko', shop),
    r('/bantuan', help),
    r('/masuk', login, { guest: true }),
    r('/masuk/verifikasi', verify, { guest: true }),
    r('/checkout/(?<slug>[\\w-]+)', checkout, { auth: true }),
    r('/pesanan/(?<code>[\\w-]+)', orderShow, { auth: true }),
    r('/dompet', wallet, { auth: true }),
    r('/akun', account, { auth: true }),
    r('/panitia', panitia, { role: 'panitia' }),
    r('/admin/konversi/baru', productForm, { role: 'admin' }),
    r('/admin/konversi/(?<slug>[\\w-]+)/ubah', productForm, { role: 'admin' }),
    r('/admin/event/baru', eventForm, { role: 'admin' }),
    r('/admin/event/(?<slug>[\\w-]+)/ubah', eventForm, { role: 'admin' }),
    r('/admin(?:/(?<section>[a-z]+))?', adminSection, { role: 'admin' }),
];
