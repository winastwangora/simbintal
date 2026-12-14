// Uji browser aplikasi /app per peran: status 200, WCAG 2.2 AA (axe-core), galat konsol, dan luapan horizontal di 360 px.
// Prasyarat: server berjalan (QA_BASE_URL) dengan basis data berisi `php artisan db:seed --class=AplikasiDemoSeeder`.
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import { createHmac } from 'node:crypto';
import { mkdirSync } from 'node:fs';

const BASE = process.env.QA_BASE_URL ?? 'http://127.0.0.1:8001';
const SANDI = 'KataSandi123!';
const RAHASIA = 'JBSWY3DPEHPK3PXP';
const FOTO = process.env.QA_FOTO_DIR;
if (FOTO) mkdirSync(FOTO, { recursive: true });

let langkahTerakhir = 0;

/** Kode TOTP tidak boleh dipakai ulang dalam satu langkah 30 detik; tunggu langkah berikutnya bila perlu. */
async function kodeBaru(rahasia) {
    while (Math.floor(Date.now() / 30000) <= langkahTerakhir) await new Promise((r) => setTimeout(r, 1000));
    langkahTerakhir = Math.floor(Date.now() / 30000);
    return totp(rahasia);
}

function totp(rahasia) {
    const abjad = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bit = '';
    for (const c of rahasia) bit += abjad.indexOf(c).toString(2).padStart(5, '0');
    const kunci = Buffer.from(bit.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const t = Buffer.alloc(8);
    t.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const h = createHmac('sha1', kunci).update(t).digest();
    const o = h[h.length - 1] & 15;
    return String((h.readUInt32BE(o) & 0x7fffffff) % 1000000).padStart(6, '0');
}

const ULID = /\/app\/[a-z-]+\/[0-9a-hjkmnp-tv-z]{26}$/i;

const PERAN = {
    'pemohon0@demo.test': { halaman: ['/app', '/app/usulan', '/app/notifikasi', '/app/akun/sandi'] },
    'operator_desa@demo.test': { halaman: ['/app', '/app/verifikasi-desa', '/app/verifikasi-desa/surat/guru_ngaji', '/app/laporan', '/app/notifikasi'], detail: '/app/verifikasi-desa' },
    'kasi_kecamatan@demo.test': { halaman: ['/app', '/app/verifikasi-kecamatan', '/app/verifikasi-kecamatan/rekap/guru_ngaji', '/app/laporan'], detail: '/app/verifikasi-kecamatan' },
    'camat@demo.test': { halaman: ['/app/verifikasi-kecamatan'], detail: '/app/verifikasi-kecamatan' },
    'admin_kesra@demo.test': { totp: true, halaman: ['/app', '/app/verifikasi-kabupaten', '/app/verifikasi-kabupaten/nominatif/guru_ngaji', '/app/sk/guru_ngaji', '/app/laporan', '/app/notifikasi', '/admin', '/admin/jejak-audit', '/admin/konten', '/admin/konten/create', '/admin/media', '/admin/kecamatan', '/admin/desa-kelurahan', '/admin/jadwal', '/admin/kuota', '/admin/akun-petugas', '/admin/akun-pemohon', '/admin/ubah-sandi'], detail: '/app/verifikasi-kabupaten' },
    'mui_kabupaten@demo.test': { totp: true, halaman: ['/app/verifikasi-kabupaten'] },
    'pimpinan@demo.test': { halaman: ['/app', '/app/dasbor', '/app/laporan'] },
};

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined });
let gagal = 0;
const lapor = (ok, teks, rinci = []) => {
    if (!ok) gagal++;
    console.log(`${ok ? 'ok   ' : 'GAGAL'} ${teks}`);
    for (const r of rinci) console.log(`      ${r}`);
};

for (const [surel, cfg] of Object.entries(PERAN).filter(([s]) => !process.env.QA_PERAN || s.startsWith(process.env.QA_PERAN))) {
    for (const lebar of [360, 1280]) {
        const ctx = await browser.newContext({ viewport: { width: lebar, height: 900 } });
        const page = await ctx.newPage();
        const galatKonsol = [];
        page.on('pageerror', (e) => galatKonsol.push('pageerror: ' + e.message));
        page.on('console', (m) => m.type() === 'error' && galatKonsol.push('console: ' + m.text()));

        await page.goto(BASE + '/masuk', { waitUntil: 'networkidle' });
        await page.fill('input[name=email]', surel);
        await page.fill('input[name=password]', SANDI);
        await page.click('button:has-text("Masuk")');
        await page.waitForLoadState('networkidle');

        if (page.url().includes('/masuk/dua-faktor')) {
            await page.fill('input[name=kode]', await kodeBaru(RAHASIA));
            await page.click('button:has-text("Verifikasi")');
            await page.waitForLoadState('networkidle');
        }

        if (page.url().includes('/masuk')) {
            lapor(false, `${surel} ${lebar}px masuk`, [`tetap di ${page.url()}`]);
            await ctx.close();
            continue;
        }

        const daftar = [...cfg.halaman];

        if (cfg.detail) {
            await page.goto(BASE + cfg.detail, { waitUntil: 'networkidle' });
            const href = await page.$$eval('a', (as) => as.map((a) => a.getAttribute('href')).filter(Boolean));
            const d = href.map((h) => h.replace(BASE, '')).find((h) => ULID.test(h) && h.startsWith(cfg.detail));
            if (d) daftar.push(d);
            else lapor(false, `${surel} ${lebar}px detail ${cfg.detail}`, ['tidak ada tautan detail usulan pada daftar (data demo kosong untuk peran/status ini?)']);
        }

        for (const path of daftar) {
            const r = await page.goto(BASE + path, { waitUntil: 'networkidle' });
            const rinci = [];
            let ok = r.status() === 200;
            if (!ok) rinci.push(`status ${r.status()}`);

            const hasil = await new AxeBuilder({ page }).exclude('button[title="Filter"]') /* tombol bawaan Filament: title="Filter" tanpa teks terlihat */.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
            for (const v of hasil.violations) {
                ok = false;
                rinci.push(`${v.impact} ${v.id}: ${v.help} (${v.nodes.length}) -> ${v.nodes[0]?.target.join(' ')}`);
            }

            const luap = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            if (lebar === 360 && luap > 1) {
                ok = false;
                const pelaku = await page.evaluate(() => [...document.querySelectorAll('body *')].filter((e) => e.getBoundingClientRect().right > window.innerWidth + 1).slice(0, 3).map((e) => `${e.tagName.toLowerCase()}${e.className ? '.' + String(e.className).split(' ')[0] : ''} (${Math.round(e.getBoundingClientRect().width)}px)`));
                rinci.push(`luapan horizontal ${luap}px: ${pelaku.join(', ')}`);
            }

            if (galatKonsol.length) {
                ok = false;
                rinci.push(...galatKonsol.splice(0));
            }

            if (FOTO) await page.screenshot({ path: `${FOTO}/${surel.split('@')[0]}-${lebar}-${path.replace(/[^a-z0-9]+/gi, '_')}.png`, fullPage: true });
            lapor(ok, `${surel} ${lebar}px ${path}`, rinci);
        }

        await ctx.close();
    }
}

await browser.close();
process.exit(gagal ? 1 : 0);
