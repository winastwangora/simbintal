<?php

namespace App\Modules\Usulan\Support;

use App\Modules\Wilayah\Enums\ProgramInsentif;
use Illuminate\Support\Facades\Validator;

/** US-6.1: isian khusus per program (data_program) dan isian umum (KK, rekening, NPWP). */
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
            'kk' => [$w, 'regex:/^\d{16}$/'],
            'rekening_bjb' => [$w, 'regex:/^\d{8,20}$/'],
            'npwp' => [$w, 'regex:/^\d{15,16}$/'],
        ];
    }

    /**
     * Batas keras simpan draf: hanya menolak isian bukan teks/angka atau terlalu panjang. Format (digit, rentang)
     * tidak menolak draf, tetapi menjadi peringatan per isian (feedback QA No. 3).
     *
     * @return array<string, list<mixed>>
     */
    public static function batasDraf(ProgramInsentif $program): array
    {
        $skalar = function (string $atribut, mixed $nilai, \Closure $gagal): void {
            if ($nilai !== null && ! is_scalar($nilai)) {
                $gagal('Isian tidak sah.');
            }
        };

        $aturan = [];
        foreach (self::kunciProgram($program) as $k) {
            $aturan["data_program.{$k}"] = ['nullable', $skalar, 'max:1000'];
        }

        return $aturan + [
            'data_program' => ['nullable', 'array'],
            'kk' => ['nullable', $skalar, 'max:30'],
            'rekening_bjb' => ['nullable', $skalar, 'max:30'],
            'npwp' => ['nullable', $skalar, 'max:30'],
        ];
    }

    /**
     * Pesan format pertama per isian (kunci bertitik, mis. data_program.jumlah_murid); isian kosong tidak diperingatkan.
     *
     * @param  array<string, mixed>  $isian
     * @return array<string, string>
     */
    public static function peringatan(ProgramInsentif $program, array $isian): array
    {
        return collect(Validator::make($isian, self::aturan($program, false), self::pesan())->errors()->messages())
            ->map(fn (array $pesan) => (string) $pesan[0])
            ->all();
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
            'kk.required' => 'Nomor KK wajib diisi.',
            'kk.regex' => 'Nomor KK harus 16 digit angka.',
            'rekening_bjb.regex' => 'Nomor rekening Bank BJB harus 8 sampai 20 digit angka.',
            'npwp.regex' => 'NPWP harus 15 atau 16 digit angka (tanpa titik dan strip).',
            '*.required' => 'Wajib diisi.',
            '*.integer' => 'Isi dengan angka bulat.',
            '*.between' => 'Nilai di luar rentang yang diizinkan.',
            '*.max' => 'Terlalu panjang.',
        ];
    }
}
