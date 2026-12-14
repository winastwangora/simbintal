# Changelog

Semua perubahan penting pada proyek SIMBINTAL dicatat di berkas ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan [Semantic Versioning](https://semver.org/).

## [1.4.0] - 2026-12-14

### Ditambahkan

- Ubah kuota massal di halaman Kuota panel Admin: pilih beberapa baris desa/kelurahan, lalu "Ubah kuota terpilih" mengisi nilai yang sama sekaligus. Aturan per baris tetap berlaku (0 sampai 1000, kosong hanya untuk Pemulasaran Jenazah, tidak di bawah jumlah terpilih, tahun anggaran lewat terkunci); baris yang tidak memenuhi syarat dilewati dan disebutkan di notifikasi, tiap perubahan tercatat di audit (feedback QA, kuota massal).
- Ubah kata sandi mandiri setelah masuk untuk semua peran: menu "Ubah kata sandi" di aplikasi (`/app/akun/sandi`) dan di menu pengguna panel Admin (`/admin/ubah-sandi`). Wajib kata sandi lama (salah 5 kali, dikunci 15 menit), sandi baru mengikuti aturan sandi dan harus berbeda dari yang lama. Setelah disimpan, sesi di perangkat lain keluar, sesi yang sedang dipakai tetap masuk; tercatat di audit (feedback QA No. 10).

### Diubah

- Pendaftaran yang ditolak karena data sudah terdaftar kini menyebut isian yang bermasalah (NIK, surel, atau nomor ponsel) di bawah isian tersebut, beserta jalan keluarnya (Masuk/Lupa sandi, ganti surel/nomor, atau hubungi operator desa/Bagian Kesra untuk NIK). Sebelumnya semua kasus memakai satu pesan umum "Pendaftaran tidak dapat diproses dengan data tersebut" (feedback QA No. 9). Pendaftaran tetap dibatasi 10 percobaan per jam per IP.

### Diperbaiki

- Halaman usulan pemohon (`/app/usulan`), kirim usulan, ajukan ulang revisi, dan validasi massal tidak lagi galat 500 setelah parameter aturan tersimpan di basis data: cache parameter aturan kini menyimpan baris mentah, bukan objek model, karena cache menolak membuka objek (`cache.serializable_classes`). Kunci cache diganti agar entri lama tidak terbaca setelah rilis.
- Pemohon yang belum memverifikasi kontak (menunggu OTP) dan lupa sandi tidak lagi buntu: Lupa sandi kini mengirim tautan atur ulang ke akun tersebut (setelah sandi diganti, Masuk mengarahkan ke verifikasi OTP); di menu Akun pemohon, Admin dapat mengirim tautan atur ulang sandi ke akun itu dan menghapus akun yang macet (data pendaftaran dan foto KTP-el ikut dihapus, tercatat di audit) agar pemohon dapat mendaftar ulang. Akun yang sudah punya usulan tidak dapat dihapus (feedback QA No. 8).

## [1.3.0] - 2026-12-12

### Ditambahkan

- Menu "Akun pemohon" di panel Admin (hak "kelola akun"): tab jumlah per status, daftar dengan NIK tersamar (cari nama/surel/NIK lengkap, filter program dan kecamatan), detail (KK tersamar, riwayat verifikasi desa, usulan), serta aksi nonaktifkan dengan alasan, aktifkan kembali ke status semula, kirim ulang kode OTP, ubah surel/ponsel (OTP dikirim ke surel baru), kirim tautan atur ulang sandi, dan cabut sesi. Dasbor menampilkan jumlah akun pemohon terdaftar (feedback QA No. 6).
- Pemohon dapat mengubah data akun, termasuk NIK dan Nomor KK, selama akun belum diverifikasi operator desa/kelurahan (status menunggu verifikasi atau perlu perbaikan); tautan "Ubah data akun" di beranda. NIK baru wajib berawalan 3603 dan belum dipakai akun lain; tanggal lahir dihitung ulang; perubahan tercatat di audit dengan NIK disamarkan. Setelah terverifikasi, data terkunci (feedback QA No. 5).
- Nomor Kartu Keluarga (KK) wajib diisi saat daftar akun (16 digit, terenkripsi dengan indeks HMAC; KK yang sama boleh dipakai anggota keluarga lain). Akun lama tanpa KK mengisinya di halaman usulan; usulan tidak dapat dikirim tanpa KK. Layar verifikasi petugas menampilkan KK tersamar. VAL-04 kini memeriksa anggota KK yang sama (feedback QA No. 1).

### Diubah

- Header situs publik menampilkan lambang Kabupaten Tangerang di kiri nama instansi; logo Tangerang Gemilang tetap di kanan (feedback QA No. 7).

### Diperbaiki

- Formulir tidak lagi "tereset" setelah galat (feedback QA No. 3): (1) daftar akun menyimpan foto KTP-el sementara sehingga tidak perlu diunggah ulang saat isian lain galat (dibersihkan otomatis setelah 24 jam; kata sandi tetap diketik ulang); (2) draf usulan menyimpan semua isian walau formatnya belum benar dan menampilkan peringatan di bawah isian yang salah (juga setelah halaman dimuat ulang), sebelumnya satu isian salah membuat seluruh draf tidak tersimpan; draf yang belum terkirim dikirim dulu sebelum formulir berkas/pernyataan/kirim. Format tetap ditegakkan saat usulan dikirim.
- VAL-01 tidak lagi mencocokkan kode kecamatan pada NIK dengan kecamatan pengusul; syaratnya cukup NIK 16 digit berawalan 3603 (Kabupaten Tangerang). Sebelumnya pemohon yang KTP-nya beda kecamatan dengan domisili tidak dapat mengirim usulan (feedback QA No. 2).
- Halaman parameter aturan validasi kini menampilkan aturan yang berlaku: parameter bawaan dibuat otomatis saat tahun anggaran dibuat atau diaktifkan, dan migrasi melengkapinya untuk tahun anggaran yang sudah ada (setelan Admin tidak ditimpa). Sebelumnya halaman kosong padahal aturan bawaan sudah berjalan (feedback QA No. 4).

## [1.2.0] - 2026-12-12

### Ditambahkan

- Halaman publik `/cek-status` (W-03): pemohon melacak usulan dengan nomor usulan dan tanggal lahir, tanpa NIK. Usulan diberi nomor (mis. `GN-2027-0001234`) saat dikirim; usulan lama yang sudah dikirim diberi nomor oleh migrasi. Tanggal lahir pemohon diisi dari NIK saat mendaftar. Percobaan dibatasi per nomor dan per IP.
- Layar temuan duplikasi kabupaten (A-08): temuan NIK ganda, rangkap program, KK sama, dan kuota terlampaui beserta usulan pembanding; Tim Verifikator Kesra dapat menggugurkan (alasan wajib, diaudit) atau meminta klarifikasi.
- Desa mengembalikan usulan ke pemohon dengan catatan (BPMN 03.2) sebelum diajukan ke kecamatan; pilihan kuota dilepas.
- Impor penerima tahun lalu (BPMN 01.3) di panel admin: templat XLSX, laporan anomali (format salah, data ganda, kode desa tidak dikenal), NIK disimpan sebagai indeks HMAC. Halaman detail kecamatan dan kabupaten menandai penerima tahun sebelumnya.
- Aturan VAL-06 (syarat Guru Ngaji, nilai dari parameter) dan VAL-09 (kelengkapan berkas). Pernyataan baru: bukan Ketua RT/RW (Pemulasaran Jenazah, VAL-07) dan tidak menerima bantuan sejenis (VAL-08).
- Notifikasi: usulan dikirim dan akun pemohon menunggu verifikasi (operator desa), rekap kecamatan ditutup (Admin Kesra), draf SK siap atau gagal (pembuat), SK ditetapkan (operator desa), konten diajukan (penerbit), peran atau hak akses diubah (petugas), dan periode dibuka (`jadwal:umumkan-periode`).
- Laporan tinjauan akses berkala `akun:tinjauan-akses` (BP-08C), tiap tanggal 1, diaudit.
- Draf yang tidak dikirim sampai akhir tahun anggaran menjadi Tidak Diajukan (`usulan:tutup-draf-akhir-tahun`).
- Laporan, dasbor, dan ekspor dapat memilih tahun anggaran; pemohon melihat usulan tahun sebelumnya.

### Diubah

- Notifikasi aksi massal (ajukan desa, validasi Kesra massal, kunci/buka kunci nominatif, SK ditetapkan, tutup pemilihan) dikirim sebagai satu ringkasan, bukan per usulan. Admin Kesra diberi tahu saat rekap kecamatan ditutup, bukan per usulan sebelumnya.
- Antrean berat mencoba ulang 3 kali (draf SK, ekspor, validasi massal, impor penerima).
- VAL-05 menandai usulan bila kuota desa belum ditetapkan, sama dengan syarat pemilihan desa.
- Nonaktifkan akun petugas wajib alasan (dicatat di audit).

### Diperbaiki

- Kunci nominatif dan draf SK ditolak bila nominal insentif belum ditetapkan (sebelumnya lampiran SK Rp0).
- Batas akhir jadwal antartahap harus berurutan (`ck_jadwal_urut`).
- Jadwal, kuota, nominal, dan parameter tahun anggaran yang sudah lewat tidak dapat diubah; aksi pemohon hanya untuk usulan tahun aktif.
- Kolom gambar daftar konten admin memiliki teks alternatif (axe `link-name`).
- Tombol Masuk tetap tampil di situs publik saat pendaftaran belum dibuka (W-01), sehingga petugas tidak perlu mengetik `/masuk`.
- Data usulan di layar detail verifikasi desa, kecamatan, dan kabupaten memakai label isian (mis. "Lama mengajar (tahun)"), bukan nama kolom mentah.
- Halaman 403 menjelaskan cara meminta akses: petugas ke Pengelola Akun Bagian Kesra (beserta peran saat ini), pemohon ke operator desa/kelurahan.

### Keamanan

- Pembaruan paket untuk advisori keamanan (`composer audit` di CI gagal sejak 11 Des): laravel/framework 13.46.0 (antara lain `X-Forwarded-Prefix` dari proxy tepercaya bisa mengarahkan URL dan tautan atur ulang sandi ke host lain, open redirect, operator injection `whereRelation`), guzzlehttp/guzzle 8.6.4 + psr7 3.6.1, nesbot/carbon 3.15.2.
- `keamanan:periksa` gagal bila `MAIL_MAILER` masih `log` atau `array` (OTP dan notifikasi tidak terkirim). Panduan setelan surel, perintah Horizon, dan penerapan `.env` di Docker Compose ditambahkan ke `docs/OPERASIONAL.md`.
- Content-Security-Policy untuk situs publik dan /app; skrip inline dan `onclick` dihapus dari tampilan.

## [1.1.0] - 2026-12-08

### Diperbaiki

- Aturan validasi VAL-01 s.d. VAL-09 memakai tindakan bawaan `KatalogAturan` bila parameter belum diatur (`ParameterAturan::aktif`). Sebelumnya aturan tanpa baris `parameter_aturan` dilewati diam-diam sampai Admin menekan "Buat parameter bawaan", termasuk cek blokir saat kunci nominatif.
- Usulan yang diajukan ulang setelah revisi kembali ke verifikator jenjang sebelumnya: revisi dari Camat/MUI Kecamatan ke Kasi PMD (Diajukan Desa, BPMN ◇04.4→04.1), revisi dari MUI Kabupaten ke Tim Kesra (Direkomendasikan Kecamatan, BPMN ◇05.5→05.3).
- Klarifikasi kabupaten mengembalikan usulan langsung ke Kasi PMD (Diajukan Desa, BPMN 05.2) tanpa lewat pemohon dan tanpa membuka lagi rekap kecamatan. Kasi PMD, Camat, dan MUI Kecamatan memutus usulan klarifikasi selama masa klarifikasi. Sebelumnya satu klarifikasi membekukan validasi semua usulan lain dari kecamatan itu dan macet setelah batas jadwal kecamatan.
- Hak akses tambahan R6 (kelola akun, edit konten, terbitkan konten, lihat audit) dilepas dari peran `admin_kesra` dan menjadi izin langsung yang dapat dicabut per pengguna. Migrasi memberi Admin Kesra yang sudah ada keempat hak itu; `akun:buat-admin` dan `AplikasiDemoSeeder` memberi admin pertama/demo; ganti peran dari Admin Kesra mencabut izin langsung.
- Syarat kunci daftar nominatif tidak lagi gugur karena pemohon menyimpan draf atau revisi (usulan Draf dan Perlu Revisi tidak dihitung).
- NIK tersamar di halaman detail verifikasi kecamatan dan kabupaten serta di PDF surat pengantar dan berita acara. Unduhan surat pengantar dan berita acara tercatat di jejak audit.

### Keamanan

- `TRUSTED_PROXIES` (`config/trustedproxy.php`) untuk TLS yang diakhiri di proxy, agar HSTS terkirim dan URL dibangkitkan dengan `https://`.
- Pencabutan sesi berlaku di semua driver sesi: `users.versi_sesi` naik setiap `CabutSesi` (ganti peran, nonaktifkan, atur ulang sandi) dan `PastikanAkunAktif` menolak sesi dengan versi lama. Sebelumnya hanya efektif di driver database, padahal produksi memakai Redis.
- Panel `/admin` memakai `SecurityHeaders` dan `PastikanAkunAktif`; sebelumnya tumpukan middleware Filament tidak memuat keduanya.
- Kirim ulang OTP paling banyak 3 kali per jam.
- Akun terkunci sementara setelah 10 kegagalan masuk (sandi atau 2FA) dalam 15 menit dari alamat mana pun; terbuka setelah jeda atau atur ulang sandi.
- Hapus media permanen tercatat di jejak audit; berkas dihapus setelah baris basis data terhapus.
- Pendaftaran menolak NIK yang tidak berawalan 3603 (BPMN 08.2).

### Diubah

- Mesin validasi menyimpan hasil semua aturan dengan satu upsert dan tidak memuat ulang data yang sama per aturan: 22 menjadi 10 kueri per usulan; validasi massal sekitar 3,5 kali lebih sedikit kueri.
- nginx mengompres aset Vite di `/build/` (CSS tema admin 722 kB menjadi 76 kB); HTML tidak dikompres (BREACH).
- OPcache image PHP disetel untuk ukuran aplikasi (256 MB, 32.531 berkas).
- Retensi terjadwal: `notifikasi:bersihkan` (12 bulan), `queue:prune-failed` (30 hari), `auth:clear-resets`, `sanctum:prune-expired`.
- Dokumentasi: `TRUSTED_PROXIES` dan langkah `php artisan optimize` setelah deploy di `docs/OPERASIONAL.md`.

## [1.0.1] - 2026-12-08

### Diperbaiki

- Menyimpan kode pemulihan 2FA akun demo (`admin_kesra@demo.test` dan `mui_kabupaten@demo.test`) menggunakan `AppAuthentication::saveRecoveryCodes()` agar ter-hash sesuai algoritma `HASH_DRIVER` (Argon2id/Bcrypt) pada `database/seeders/AplikasiDemoSeeder.php`. Sebelumnya kode pemulihan tersimpan dalam teks polos sehingga input non-6-digit di `/masuk/dua-faktor` memicu `RuntimeException` (HTTP 500) saat `Hash::check()`.
- Menambahkan tes regresi Pest pada `tests/Feature/MasukDanDaftarWebTest.php` untuk memastikan kode pemulihan 2FA akun demo tersimpan ter-hash dan input non-6-digit ditolak dengan galat validasi `kode` (bukan HTTP 500).

## [1.0.0] - 2026-12-06

### Ditambahkan

- Rilis awal SIMBINTAL Tahap 1 (E0–E13): website publik & CMS Filament (`/admin`), pendaftaran mandiri pemohon (NIK terenkripsi + blind index HMAC + OTP surel), RBAC 8 peran & cakupan wilayah (`WilayahScope`), 2FA TOTP untuk peran kabupaten, formulir usulan & mesin validasi (`VAL-01..09`), verifikasi berjenjang (desa, kecamatan, kabupaten), kunci nominatif, pembuatan draf SK (DOCX/XLSX/PDF via Gotenberg), notifikasi, jejak audit append-only, laporan & ekspor, API nominatif v1 (Sanctum + Scramble), dan cadangan terenkripsi harian.
- Revamp UI tema magenta Pemkab Tangerang, font Poppins & Inter, dan logo Tangerang Gemilang.
