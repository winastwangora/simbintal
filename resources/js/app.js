// Menu navigasi ponsel: tombol dengan aria-expanded, tutup dengan Escape atau klik di luar,
// fokus kembali ke tombol. Tanpa JavaScript, menu tetap tampil (lihat class no-js di layout).
import { pasangHero } from './hero.js';

document.documentElement.classList.remove('no-js');

document.querySelectorAll('[data-hero-demo]').forEach(pasangHero);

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
