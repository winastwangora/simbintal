<?php

namespace App\Filament\Widgets;

use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Filament\Resources\AkunPemohonResource;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Models\Konten;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Ringkasan dasbor admin: usulan tahun aktif (terskop wilayah), antrean Kesra, akun, dan konten. */
class RingkasanSimbintal extends StatsOverviewWidget
{
    protected static ?int $sort = -1;

    protected ?string $heading = 'Ringkasan';

    protected function getStats(): array
    {
        $tahun = TahunAnggaran::aktif();
        $usulan = fn () => Usulan::query()->when($tahun, fn ($q) => $q->where('tahun_anggaran_id', $tahun->id), fn ($q) => $q->whereRaw('1 = 0'));

        return [
            Stat::make('Usulan tahun '.($tahun->tahun ?? '-'), number_format($usulan()->count(), 0, ',', '.'))
                ->description('Seluruh status')
                ->descriptionIcon(Heroicon::OutlinedDocumentDuplicate)
                ->color('primary')
                ->url(route('app.laporan')),
            Stat::make('Menunggu validasi Kesra', number_format($usulan()->where('status', StatusUsulan::DirekomendasikanKecamatan->value)->count(), 0, ',', '.'))
                ->description('Direkomendasikan kecamatan')
                ->descriptionIcon(Heroicon::OutlinedShieldCheck)
                ->color('info')
                ->url(route('app.verifikasi-kabupaten')),
            Stat::make('Akun pemohon menunggu', number_format(Pemohon::whereHas('pengguna', fn ($q) => $q->where('status', StatusAkun::MenungguVerifikasi->value))->count(), 0, ',', '.'))
                ->description('Verifikasi desa/kelurahan')
                ->descriptionIcon(Heroicon::OutlinedIdentification)
                ->color('warning'),
            self::akunPemohon(),
            Stat::make('Konten menunggu tinjauan', number_format(Konten::where('status', StatusKonten::MenungguTinjauan->value)->count(), 0, ',', '.'))
                ->description(number_format(Konten::where('status', StatusKonten::Terbit->value)->count(), 0, ',', '.').' konten terbit')
                ->descriptionIcon(Heroicon::OutlinedNewspaper)
                ->color('success'),
        ];
    }

    /** Menurut dokumen feedback QA No. 6: Admin perlu tahu jumlah akun pemohon. */
    private static function akunPemohon(): Stat
    {
        $jumlah = AkunPemohonResource::jumlahPerStatus();
        $angka = fn (StatusAkun $s) => number_format((int) ($jumlah[$s->value] ?? 0), 0, ',', '.');

        return Stat::make('Akun pemohon terdaftar', number_format((int) $jumlah->sum(), 0, ',', '.'))
            ->description($angka(StatusAkun::Terverifikasi).' terverifikasi, '.$angka(StatusAkun::MenungguOtp).' menunggu verifikasi kontak')
            ->descriptionIcon(Heroicon::OutlinedUsers)
            ->color('primary')
            ->url(AkunPemohonResource::canViewAny() ? AkunPemohonResource::getUrl() : null);
    }
}
