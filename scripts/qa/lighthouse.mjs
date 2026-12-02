// US-3.4 / NFR-01: Performance >= 80, Accessibility >= 90, LCP < 2,5 s (mobile, simulasi 4G).
import lighthouse from 'lighthouse';
import * as chromeLauncher from 'chrome-launcher';
import { BASE, HALAMAN } from './halaman.mjs';

const MIN = { performance: 0.8, accessibility: 0.9 };
const MAKS_LCP_MS = 2500;
const diperiksa = HALAMAN.filter((p) => p !== '/tidak-ada'); // 404 bukan target skor

const chrome = await chromeLauncher.launch({
    chromePath: process.env.CHROME_PATH || undefined,
    chromeFlags: ['--headless', '--no-sandbox'],
});
let gagal = 0;

for (const path of diperiksa) {
    const { lhr } = await lighthouse(BASE + path, {
        port: chrome.port,
        output: 'json',
        logLevel: 'error',
        onlyCategories: ['performance', 'accessibility'],
    });
    const perf = lhr.categories.performance.score;
    const a11y = lhr.categories.accessibility.score;
    const lcp = lhr.audits['largest-contentful-paint'].numericValue;
    const ok = perf >= MIN.performance && a11y >= MIN.accessibility && lcp < MAKS_LCP_MS;
    if (!ok) gagal++;
    console.log(`${ok ? 'ok   ' : 'GAGAL'} ${path} perf=${Math.round(perf * 100)} a11y=${Math.round(a11y * 100)} lcp=${Math.round(lcp)}ms`);
}

await chrome.kill();
process.exit(gagal ? 1 : 0);
