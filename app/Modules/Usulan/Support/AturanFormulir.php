<?php

namespace App\Modules\Usulan\Support;

use App\Modules\Wilayah\Enums\ProgramInsentif;

/** US-6.1: isian khusus per program (data_program) dan isian umum (rekening, NPWP). */
final class AturanFormulir
{
    /**
     * Aturan format untuk simpan draf (isian boleh kosong) atau kirim (semua wajib).
     *
     * @return array<string, list<string>>
     */
    public static function aturan(ProgramInsentif $program, bool $wajib): array
    {
        $w = $wajib ? 'required' : 'nullable';

        $program = match ($program) {
            ProgramInsentif::GuruNgaji => [
                'data_program.lama_mengajar_tahun' => [$w, 'integer', 'between:0,80'],
                'data_program.jumlah_murid' => [$w, 'integer', 'between:1,500'],
                'data_program.tempat_mengajar' => [$w, 'string', 'max:150'],
            ],
            ProgramInsentif::PemulasaranJenazah => [
                'data_program.pengalaman' => [$w, 'string', 'max:1000'],
                'data_program.wilayah_layanan' => [$w, 'string', 'max:200'],
            ],
        };

        return $program + [
            'rekening_bjb' => [$w, 'regex:/^\d{8,20}$/'],
            'npwp' => [$w, 'regex:/^\d{15,16}$/'],
        ];
    }

    /** @return list<string> kunci data_program yang sah per program */
    public static function kunciProgram(ProgramInsentif $program): array
    {
        return match ($program) {
            ProgramInsentif::GuruNgaji => ['lama_mengajar_tahun', 'jumlah_murid', 'tempat_mengajar'],
            ProgramInsentif::PemulasaranJenazah => ['pengalaman', 'wilayah_layanan'],
        };
    }

    private const LABEL = [
        'lama_mengajar_tahun' => 'Lama mengajar (tahun)',
        'jumlah_murid' => 'Jumlah murid',
        'tempat_mengajar' => 'Tempat mengajar',
        'pengalaman' => 'Pengalaman',
        'wilayah_layanan' => 'Wilayah layanan',
    ];

    public static function label(string $kunci): string
    {
        return self::LABEL[$kunci] ?? ucfirst(str_replace('_', ' ', $kunci));
    }

    /** @return array<string, string> */
    public static function pesan(): array
    {
        return [
            'rekening_bjb.regex' => 'Nomor rekening Bank BJB harus 8 sampai 20 digit angka.',
            'npwp.regex' => 'NPWP harus 15 atau 16 digit angka (tanpa titik dan strip).',
            '*.required' => 'Wajib diisi.',
            '*.integer' => 'Isi dengan angka bulat.',
            '*.between' => 'Nilai di luar rentang yang diizinkan.',
            '*.max' => 'Terlalu panjang.',
        ];
    }
}
