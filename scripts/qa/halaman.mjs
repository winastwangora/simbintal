// Daftar halaman yang diperiksa oleh cek-360 dan lighthouse.
export const BASE = process.env.QA_BASE_URL ?? 'http://127.0.0.1:8000';
export const HALAMAN = ['/', '/profil', '/layanan', '/berita', '/agenda', '/cari?q=guru', '/cek-status', '/tidak-ada'];
