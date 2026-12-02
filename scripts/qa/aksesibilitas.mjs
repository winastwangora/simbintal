// NFR-02: WCAG 2.2 AA dengan axe-core di lebar ponsel dan desktop, termasuk menu ponsel terbuka.
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import { BASE, HALAMAN } from './halaman.mjs';

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined });
let gagal = 0;

for (const lebar of [360, 1440]) {
    const ctx = await browser.newContext({ viewport: { width: lebar, height: 900 } });
    const page = await ctx.newPage();

    for (const path of HALAMAN) {
        await page.goto(BASE + path, { waitUntil: 'networkidle' });

        const kondisi = [['tertutup', null]];
        if (lebar < 1280 && path === '/') kondisi.push(['menu terbuka', '[data-menu-tombol]']);

        for (const [nama, klik] of kondisi) {
            if (klik) await page.click(klik);
            const hasil = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
            const v = hasil.violations;
            if (v.length) gagal += v.length;
            console.log(`${v.length ? 'GAGAL' : 'ok   '} ${lebar}px ${path}${klik ? ' (' + nama + ')' : ''}`);
            for (const x of v) console.log(`      ${x.impact} ${x.id}: ${x.help} (${x.nodes.length}) -> ${x.nodes[0]?.target.join(' ')}`);
        }
    }
    await ctx.close();
}

await browser.close();
process.exit(gagal ? 1 : 0);
