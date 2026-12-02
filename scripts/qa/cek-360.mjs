// NFR-03: layar 360 px tanpa gulir horizontal. Gagal bila ada halaman yang melebar.
import { chromium } from 'playwright';
import { BASE, HALAMAN } from './halaman.mjs';

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined });
let gagal = 0;

for (const lebar of [360, 1366]) {
    const ctx = await browser.newContext({ viewport: { width: lebar, height: 740 } });
    const page = await ctx.newPage();

    for (const path of HALAMAN) {
        await page.goto(BASE + path, { waitUntil: 'networkidle' });
        const { sw, cw } = await page.evaluate(() => ({
            sw: document.documentElement.scrollWidth,
            cw: document.documentElement.clientWidth,
        }));
        const ok = sw <= cw;
        if (!ok) gagal++;
        console.log(`${ok ? 'ok     ' : 'MELEBAR'} ${lebar}px ${path}${ok ? '' : ` (scrollWidth ${sw} > clientWidth ${cw})`}`);
    }
    await ctx.close();
}

await browser.close();
process.exit(gagal ? 1 : 0);
