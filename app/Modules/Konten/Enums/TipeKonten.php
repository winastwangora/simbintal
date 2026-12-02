<?php

namespace App\Modules\Konten\Enums;

enum TipeKonten: string
{
    case Halaman = 'halaman';
    case Berita = 'berita';
    case Artikel = 'artikel';
    case Pengumuman = 'pengumuman';
    case Agenda = 'agenda';
    case Galeri = 'galeri';
    case Dokumen = 'dokumen';
}
