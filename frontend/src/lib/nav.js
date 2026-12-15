/* Navigasi SPA. Fungsi aslinya didaftarkan oleh main.js (menghindari import melingkar). */
const impl = { go: (to) => { location.href = to; }, refresh: () => location.reload() };
export const registerNav = (go, refresh) => { impl.go = go; impl.refresh = refresh; };
export const go = (to, opts) => impl.go(to, opts);
export const refresh = () => impl.refresh();
/** Lempar dari page() untuk mengalihkan ke URL lain. */
export const redirect = (to) => { throw { redirect: to }; };
