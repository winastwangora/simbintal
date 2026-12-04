// E13: uji beban k6, 300 pengguna serentak (PRD NFR). Jalankan di staging, bukan production:
//   k6 run -e BASE_URL=https://staging.example.go.id scripts/k6/beban.js
// Opsional alur masuk: -e EMAIL=... -e SANDI=... (akun uji) untuk memeriksa halaman /app.
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8080';

export const options = {
    scenarios: {
        publik: {
            executor: 'ramping-vus',
            stages: [
                { duration: '1m', target: 100 },
                { duration: '3m', target: 300 },
                { duration: '1m', target: 0 },
            ],
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<1500'],
    },
};

const halaman = ['/', '/berita', '/program', '/layanan', '/up'];

export default function () {
    const p = halaman[Math.floor(Math.random() * halaman.length)];
    const r = http.get(`${BASE}${p}`);
    check(r, { 'status 200 atau 404 halaman belum ada': (x) => x.status === 200 || x.status === 404 });

    if (__ENV.EMAIL && __ENV.SANDI && Math.random() < 0.2) {
        const form = http.get(`${BASE}/masuk`);
        const token = form.html().find('input[name=_token]').first().attr('value');
        const masuk = http.post(`${BASE}/masuk`, { _token: token, email: __ENV.EMAIL, password: __ENV.SANDI }, { redirects: 5 });
        check(masuk, { 'masuk berhasil': (x) => x.status === 200 });
        http.get(`${BASE}/app`);
    }

    sleep(1 + Math.random() * 2);
}
