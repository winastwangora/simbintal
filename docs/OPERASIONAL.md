# Panduan Operasional SIMBINTAL (E13)

## 1. Cadangan

- **Isi:** dump basis data (`mysqldump --single-transaction`, tanpa sandi di argumen) + seluruh berkas disk `private` (KTP, berkas usulan, surat, BA, SK), dalam satu ZIP yang disandikan libsodium (XChaCha20-Poly1305 berpotongan) dengan `BACKUP_KEY`.
- **Jadwal (WIB):** `cadangan:buat` 02:00 harian, `cadangan:bersihkan` 03:00 (retensi 30 hari, cadangan terbaru tidak pernah dihapus), `cadangan:uji` Minggu 04:00. Butuh `php artisan schedule:work` (kontainer `scheduler`).
- **Tujuan:** disk `cadangan` (`BACKUP_PATH`). Di produksi arahkan ke volume/penyimpanan terpisah dari server aplikasi; `keamanan:periksa` menolak jika berada di dalam direktori private.
- **Kunci:** `php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'`. Simpan `BACKUP_KEY` di brankas terpisah dari cadangan dan dari `APP_KEY`. **Kunci hilang = cadangan tidak dapat dibuka.** Rotasi: buat kunci baru, jalankan `cadangan:buat`; cadangan lama tetap butuh kunci lama sampai lewat retensi.
- **Mysqldump** harus terpasang di kontainer aplikasi (klien MySQL).
- **Uji pemulihan:** `php artisan cadangan:uji [nama]` memeriksa checksum, mendekripsi, membuka arsip, memastikan dump valid dan jumlah berkas sesuai manifest. Uji ini TIDAK mengimpor dump ke MySQL; lakukan latihan pemulihan penuh ke basis data sementara minimal sekali sebelum go-live dan sesudah perubahan skema besar.

### Pemulihan manual

```bash
php artisan cadangan:pulihkan cadangan-YYYYMMDD-HHMMSS /tmp/pulih
mysql -h HOST -u USER -p NAMA_DB < /tmp/pulih/db.sql
cp -a /tmp/pulih/berkas/. storage/app/private/
```

Setelah pulih: `php artisan migrate --force`, `php artisan optimize:clear`, restart Horizon.

Setelah deploy di staging/production: `php artisan migrate --force`, `php artisan optimize` (cache config, rute, tampilan, event), lalu restart PHP-FPM dan Horizon. Kode aplikasi tidak memanggil `env()` di luar `config/`, jadi cache config aman.

## 2. Daftar periksa hardening

`php artisan keamanan:periksa` (keluar 1 bila ada butir gagal). Wajib lolos di staging dan production: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` https, `SESSION_SECURE_COOKIE=true`, sesi ≤ 60 menit dan driver database/redis, antrean bukan `sync`, `MAIL_MAILER` bukan `log`/`array`, `DB_CONNECTION=mysql`, `BLIND_INDEX_KEY` dan `BACKUP_KEY` valid dan berbeda, `SANDI_CEK_BOCOR=true`, `GOTENBERG_URL`, cadangan di luar direktori private.

Bila TLS diakhiri di proxy/penyeimbang beban di depan nginx (compose hanya `listen 80`), isi `TRUSTED_PROXIES` dengan IP/CIDR proxy itu. Tanpanya `X-Forwarded-Proto` diabaikan: HSTS tidak pernah terkirim, URL yang dibangkitkan (aset, tautan bertanda tangan) memakai `http://`, dan tautan bertanda tangan bisa ditolak.

Kunci yang tidak boleh berubah tanpa prosedur: `BLIND_INDEX_KEY` (mengubahnya membuat pencarian NIK/KK tidak cocok) dan `APP_KEY` (data terenkripsi tidak terbaca).

## 3. Surel dan antrean (Horizon)

Surel dikirim lewat antrean `notifikasi`, tidak langsung saat permintaan: OTP pendaftaran pemohon, undangan aktivasi petugas, tautan atur ulang sandi, keputusan dan pengingat verifikasi akun, serta perubahan status usulan. Surel butuh dua hal: `MAIL_*` terisi dan Horizon berjalan. Bila salah satu tidak terpenuhi, pendaftaran tetap tampak berhasil (akun tersimpan berstatus menunggu OTP) tetapi kodenya tidak pernah sampai; pendaftaran ulang dengan surel atau nomor ponsel yang sama ditolak. Menurut dokumen feedback (QA No. 9): pesan penolakannya menyebut isian yang sudah terdaftar (NIK, surel, atau nomor ponsel), bukan lagi pesan umum "Pendaftaran tidak dapat diproses...". Setelah surel beres, pemohon cukup **Masuk** dengan surel dan sandi semula: ia diarahkan ke halaman verifikasi dan kode dikirim ulang. Menurut dokumen feedback (QA No. 8): bila sandinya lupa, pemohon memakai **Lupa sandi** (berlaku juga untuk akun yang menunggu OTP), atau Admin mengirim tautan atur ulang sandi / menghapus akun itu dari menu Akun pemohon agar pemohon mendaftar ulang.

### Setelan surel

```
MAIL_MAILER=smtp
MAIL_SCHEME=smtp          # smtps untuk port 465
MAIL_HOST=smtp.penyedia.example
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="noreply@domain-yang-diizinkan-penyedia"
MAIL_FROM_NAME="SIMBINTAL"
```

`MAIL_MAILER=log` (bawaan `.env.example`) hanya menulis surel ke `storage/logs/laravel.log`; pakai di lokal saja. `keamanan:periksa` menolak `log` dan `array`. `MAIL_FROM_ADDRESS` harus domain yang diizinkan penyedia SMTP, kalau tidak surel ditolak atau masuk spam.

Uji kirim langsung (tanpa antrean) setelah setelan diterapkan:

```bash
docker compose exec -u www-data app php artisan tinker --execute='Illuminate\Support\Facades\Mail::raw("Uji surel SIMBINTAL", fn ($m) => $m->to("alamat@anda.example"));'
```

### Horizon

Horizon (`laravel/horizon`) menjalankan worker antrean `notifikasi` (prioritas tinggi), `default`, dan `berat` (lihat `config/horizon.php`). Tanpa Horizon pekerjaan menumpuk di Redis: surel tidak terkirim dan tidak tercatat di log. Dasbor `/horizon` (Admin Kesra) menampilkan pekerjaan tertunda dan gagal.

Docker Compose (service `horizon`):

```bash
docker compose ps horizon        # status, harus Up
docker compose up -d horizon     # nyalakan
docker compose stop horizon      # matikan
docker compose logs -f horizon   # log worker
```

`docker-compose.yml` tidak memasang `restart:`: bila Horizon atau scheduler berhenti (galat, server dinyalakan ulang), keduanya tidak menyala sendiri. Periksa `docker compose ps` setelah server dinyalakan ulang.

Tanpa Docker (Horizon dijaga supervisor):

```bash
php artisan horizon:status       # running / paused / inactive
php artisan horizon:terminate    # berhenti setelah pekerjaan berjalan selesai; supervisor menyalakan ulang
php artisan horizon:pause        # berhenti mengambil pekerjaan
php artisan horizon:continue     # lanjut mengambil pekerjaan
```

### Mengubah `.env` di Docker Compose

`.env` dimuat lewat `env_file`, jadi nilainya masuk ke kontainer hanya saat kontainer dibuat; `docker compose restart` tetap memakai nilai lama. Cache config (`bootstrap/cache/config.php`) juga menyimpan nilai lama sampai dibuat ulang.

```bash
docker compose up -d app horizon scheduler          # buat ulang kontainer dengan .env baru
docker compose exec -u www-data app php artisan optimize        # cache ulang config dengan nilai baru
docker compose restart horizon scheduler            # muat config baru
```

## 4. Uji beban

`k6 run -e BASE_URL=https://staging... scripts/k6/beban.js` (300 pengguna serentak, ambang p95 < 1,5 dtk, gagal < 1%). Jalankan hanya di staging. Alur masuk opsional lewat `-e EMAIL -e SANDI` dengan akun uji.

## 5. Audit dependensi

`composer audit` dan `npm audit --audit-level=high` berjalan di CI (job `test`).

## 6. API

Token: `php artisan api:buat-token {email} {nama}` (Admin Kesra/Pimpinan, ability `nominatif:read`, 90 hari). Dokumentasi: `/api/docs` (Admin Kesra). Cabut semua token pengguna: `CabutSesi`.

## QA browser /app (lokal)

`npm run qa:app` login per peran (360 & 1280 px) dan cek status 200, axe-core WCAG 2.2 AA, galat konsol, luapan horizontal. Butuh server dengan data demo:

```
DB_DATABASE=/tmp/qa.sqlite php artisan migrate --force
DB_DATABASE=/tmp/qa.sqlite php artisan db:seed --class=AplikasiDemoSeeder --force   # ditolak di production
CHROME_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" npm run qa:app
```

Catatan: tombol filter bawaan Filament (`button[title="Filter"]`) dikecualikan dari axe. Belum dijalankan di CI.
