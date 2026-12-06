// Menu navigasi ponsel: tombol dengan aria-expanded, tutup dengan Escape atau klik di luar,
// fokus kembali ke tombol. Tanpa JavaScript, menu tetap tampil (lihat class no-js di layout).
import { pasangHero } from './hero.js';
import { pasangKtp } from './berkas.js';
import { pasangDraf } from './usulan.js';

document.documentElement.classList.remove('no-js');

document.querySelectorAll('[data-hero-demo]').forEach(pasangHero);
document.querySelectorAll('[data-formulir-daftar], [data-kompres]').forEach(pasangKtp);
document.querySelectorAll('[data-draf-form]').forEach(pasangDraf);

// Ringkasan galat formulir menerima fokus agar pembaca layar langsung membacanya.
document.querySelector('[data-ringkasan-galat]')?.focus();

const tombol = document.querySelector('[data-menu-tombol]');
const menu = document.getElementById('menu-ponsel');

if (tombol && menu) {
    const atur = (buka) => {
        tombol.setAttribute('aria-expanded', String(buka));
        menu.hidden = !buka;
        document.body.classList.toggle('overflow-hidden', buka);
    };

    atur(false);

    tombol.addEventListener('click', () => atur(tombol.getAttribute('aria-expanded') !== 'true'));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && tombol.getAttribute('aria-expanded') === 'true') {
            atur(false);
            tombol.focus();
        }
    });

    menu.addEventListener('click', (e) => {
        if (e.target.closest('a')) atur(false);
    });

    window.matchMedia('(min-width: 1280px)').addEventListener('change', (e) => {
        if (e.matches) atur(false);
    });
}

// Tombol tampilkan/sembunyikan kata sandi pada <x-isian type="password">.
document.querySelectorAll('[data-tampil-sandi]').forEach((tombol) => {
    const input = document.getElementById(tombol.dataset.tampilSandi);
    if (!input) return;
    tombol.hidden = false;
    tombol.addEventListener('click', () => {
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        tombol.setAttribute('aria-pressed', String(tampil));
        tombol.querySelector('[data-ikon-tampil]')?.classList.toggle('hidden', tampil);
        tombol.querySelector('[data-ikon-sembunyi]')?.classList.toggle('hidden', !tampil);
    });
});
