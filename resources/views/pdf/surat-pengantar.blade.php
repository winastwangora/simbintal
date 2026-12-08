<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Surat Pengantar</title>
<style>body{font-family:serif;font-size:12pt;margin:2cm}table{border-collapse:collapse;width:100%}td,th{border:1px solid #000;padding:4px 6px;text-align:left}.ttd{margin-top:3cm;width:8cm;margin-left:auto;text-align:center}</style></head>
<body>
<p style="text-align:right">{{ $desa->nama }}, {{ $tanggal->translatedFormat('j F Y') }}</p>
<p>Kepada Yth.<br>Camat {{ $desa->kecamatan->nama }}<br>di Tempat</p>
<p><strong>Perihal: Pengantar usulan {{ $program->label() }} Tahun Anggaran {{ $tahun->tahun }}</strong></p>
<p>Bersama ini {{ $desa->jenis === 'kelurahan' ? 'Kelurahan' : 'Desa' }} {{ $desa->nama }} mengajukan {{ $daftar->count() }} usulan penerima insentif {{ $program->label() }} sebagai berikut:</p>
<table><thead><tr><th>No</th><th>Nama</th><th>NIK</th></tr></thead><tbody>
@foreach ($daftar as $i => $u)
<tr><td>{{ $i + 1 }}</td><td>{{ $u->pemohon->pengguna->name }}</td><td>{{ $u->pemohon->nikTersamar() }}</td></tr>
@endforeach
</tbody></table>
<p>Demikian surat pengantar ini disampaikan, atas perhatian Bapak/Ibu diucapkan terima kasih.</p>
<div class="ttd">Kepala {{ $desa->jenis === 'kelurahan' ? 'Kelurahan' : 'Desa' }} {{ $desa->nama }}<br><br><br><br>(................................)</div>
</body></html>
