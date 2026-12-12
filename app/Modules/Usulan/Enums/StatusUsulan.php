<?php

namespace App\Modules\Usulan\Enums;

/**
 * State machine usulan (PRD 8). Transisi sah didefinisikan di satu tempat; tiap perubahan status wajib lewat
 * UbahStatusUsulan yang memanggil bolehMenjadi().
 */
enum StatusUsulan: string
{
    case Draf = 'draf';
    case Dikirim = 'dikirim';
    case DiajukanDesa = 'diajukan_desa';
    case TidakDiajukan = 'tidak_diajukan';
    case DiverifikasiKecamatan = 'diverifikasi_kecamatan';
    case DirekomendasikanKecamatan = 'direkomendasikan_kecamatan';
    case DivalidasiKesra = 'divalidasi_kesra';
    case DisetujuiMuiKabupaten = 'disetujui_mui_kabupaten';
    case Nominatif = 'nominatif';
    case SkDitetapkan = 'sk_ditetapkan';
    case PerluRevisi = 'perlu_revisi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Dikirim => 'Dikirim, menunggu pemilihan desa/kelurahan',
            self::DiajukanDesa => 'Diajukan desa/kelurahan ke kecamatan',
            self::TidakDiajukan => 'Tidak diajukan desa/kelurahan',
            self::DiverifikasiKecamatan => 'Diverifikasi kecamatan',
            self::DirekomendasikanKecamatan => 'Direkomendasikan kecamatan',
            self::DivalidasiKesra => 'Divalidasi Bagian Kesra',
            self::DisetujuiMuiKabupaten => 'Disetujui MUI Kabupaten',
            self::Nominatif => 'Masuk daftar nominatif',
            self::SkDitetapkan => 'SK ditetapkan',
            self::PerluRevisi => 'Perlu revisi',
            self::Ditolak => 'Ditolak',
        };
    }

    /** Nada visual lencana: netral, proses, sukses, peringatan, bahaya. Warna selalu disertai ikon dan teks. */
    public function nada(): string
    {
        return match ($this) {
            self::Draf => 'netral',
            self::Dikirim, self::DiajukanDesa, self::DiverifikasiKecamatan, self::DirekomendasikanKecamatan, self::DivalidasiKesra => 'proses',
            self::DisetujuiMuiKabupaten, self::Nominatif, self::SkDitetapkan => 'sukses',
            self::PerluRevisi, self::TidakDiajukan => 'peringatan',
            self::Ditolak => 'bahaya',
        };
    }

    /** Nama Heroicon (mini) untuk lencana status. */
    public function ikon(): string
    {
        return match ($this->nada()) {
            'netral' => 'pencil-square',
            'proses' => 'arrow-path',
            'sukses' => 'check-circle',
            'peringatan' => 'exclamation-triangle',
            default => 'x-circle',
        };
    }

    /**
     * Status yang bisa dituju secara langsung dari status ini (tanpa memandang aktor).
     *
     * @return list<self>
     */
    public function tujuanSah(): array
    {
        return match ($this) {
            self::Draf => [self::Dikirim, self::TidakDiajukan],
            self::Dikirim => [self::DiajukanDesa, self::TidakDiajukan, self::PerluRevisi, self::Ditolak],
            self::DiajukanDesa => [self::DiverifikasiKecamatan, self::PerluRevisi, self::Ditolak],
            self::DiverifikasiKecamatan => [self::DirekomendasikanKecamatan, self::PerluRevisi, self::Ditolak],
            // Diajukan Desa dari jenjang kabupaten: klarifikasi ke kecamatan (BPMN 05.2).
            self::DirekomendasikanKecamatan => [self::DivalidasiKesra, self::DiajukanDesa, self::PerluRevisi, self::Ditolak],
            self::DivalidasiKesra => [self::DisetujuiMuiKabupaten, self::DiajukanDesa, self::PerluRevisi, self::Ditolak],
            self::DisetujuiMuiKabupaten => [self::Nominatif, self::DiajukanDesa, self::PerluRevisi, self::Ditolak],
            self::Nominatif => [self::SkDitetapkan, self::DisetujuiMuiKabupaten],
            // Kembali ke verifikator jenjang sebelumnya (kembali_ke_jenjang menentukan yang mana).
            self::PerluRevisi => [self::TidakDiajukan, self::Dikirim, self::DiajukanDesa, self::DiverifikasiKecamatan, self::DirekomendasikanKecamatan, self::DivalidasiKesra],
            self::TidakDiajukan, self::SkDitetapkan, self::Ditolak => [],
        };
    }

    /** BPMN ◇04.4 ke 04.1 dan ◇05.5 ke 05.3: usulan yang diajukan ulang kembali ke verifikator jenjang sebelumnya. */
    public function tujuanSetelahRevisi(): self
    {
        return match ($this) {
            self::DiverifikasiKecamatan => self::DiajukanDesa,
            self::DivalidasiKesra => self::DirekomendasikanKecamatan,
            default => $this,
        };
    }

    public function bolehMenjadi(self $tujuan): bool
    {
        return in_array($tujuan, $this->tujuanSah(), true);
    }

    /** Pemohon masih boleh mengubah isian dan berkas. */
    public function bisaDiubahPemohon(): bool
    {
        return in_array($this, [self::Draf, self::PerluRevisi], true);
    }
}
