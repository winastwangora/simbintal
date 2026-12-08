<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Berita Acara</title>
<style>body{font-family:serif;font-size:12pt;margin:2cm}table{border-collapse:collapse;width:100%}td,th{border:1px solid #000;padding:4px 6px;text-align:left}.ttd{margin-top:2cm;display:flex;justify-content:space-between;text-align:center}</style></head>
<body>
<h2 style="text-align:center">BERITA ACARA VERIFIKASI USULAN<br>{{ strtoupper($program->label()) }} TAHUN ANGGARAN {{ $tahun->tahun }}</h2>
<p>Pada {{ $tanggal->translatedFormat('j F Y') }}, Kecamatan {{ $kecamatan->nama }} telah memverifikasi dan merekomendasikan {{ $daftar->count() }} usulan sebagai berikut:</p>
<table><thead><tr><th>No</th><th>Nama</th><th>NIK</th><th>Desa/Kelurahan</th></tr></thead><tbody>
@foreach ($daftar as $i => $u)
<tr><td>{{ $i + 1 }}</td><td>{{ $u->pemohon->pengguna->name }}</td><td>{{ $u->pemohon->nikTersamar() }}</td><td>{{ $u->desaKelurahan->nama }}</td></tr>
@endforeach
</tbody></table>
<p>Demikian Berita Acara ini dibuat untuk digunakan sebagaimana mestinya.</p>
<div class="ttd"><div>Kasi PMD<br><br><br><br>(................)</div><div>Ketua MUI Kecamatan<br><br><br><br>(................)</div><div>Camat {{ $kecamatan->nama }}<br><br><br><br>(................)</div></div>
</body></html>
