# Sumber data wilayah

`wilayah-kab-tangerang-2025.csv` berisi 29 kecamatan dan 274 desa/kelurahan (246 desa, 28 kelurahan)
Kabupaten Tangerang (kode 36.03) dalam format templat impor SIMBINTAL.

- Diambil dari `db/wilayah.sql` repositori terbuka https://github.com/cahyadsn/wilayah (lisensi MIT,
  hak cipta Cahya DSN). Berkas itu menyatakan datanya sesuai **Kepmendagri No 300.2.2-2138 Tahun 2025**.
- Diunduh 2 Desember 2026; hanya baris berawalan `36.03` yang diambil. Kode ditulis tanpa titik.
- Kolom `jenis` diturunkan dari digit ke-7 kode desa (1 = kelurahan, 2 = desa), konvensi Kemendagri.

Data ini bukan rilis resmi Pemkab. Sebelum dipakai untuk penetapan, cocokkan dengan Kepmendagri terbaru
atau data Bagian Tata Pemerintahan. Perbaikan cukup dengan mengimpor ulang berkas yang sudah dikoreksi:
impor memperbarui berdasarkan kode dan tidak menghapus wilayah.
