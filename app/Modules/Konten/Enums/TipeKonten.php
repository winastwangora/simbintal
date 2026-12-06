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

    public function label(): string
    {
        return match ($this) {
            self::Halaman => 'Halaman',
            self::Berita => 'Berita',
            self::Artikel => 'Artikel',
            self::Pengumuman => 'Pengumuman',
            self::Agenda => 'Agenda',
            self::Galeri => 'Galeri',
            self::Dokumen => 'Dokumen',
        };
    }

    /** Nama ikon Heroicon (outline) untuk tipe ini; dipakai sebagai gambar pengganti di kartu publik. */
    public function ikon(): string
    {
        return match ($this) {
            self::Halaman => 'document-text',
            self::Berita, self::Artikel => 'newspaper',
            self::Pengumuman => 'megaphone',
            self::Agenda => 'calendar-days',
            self::Galeri => 'photo',
            self::Dokumen => 'arrow-down-tray',
        };
    }
}
