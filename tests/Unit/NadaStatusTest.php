<?php

namespace Tests\Unit;

use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Usulan\Enums\StatusUsulan;
use PHPUnit\Framework\TestCase;

/** Lencana status: setiap status punya nada dan ikon yang konsisten; nada dipakai juga untuk ringkasan beranda. */
class NadaStatusTest extends TestCase
{
    public function test_nada_status_usulan(): void
    {
        $this->assertSame('netral', StatusUsulan::Draf->nada());
        $this->assertSame('proses', StatusUsulan::DirekomendasikanKecamatan->nada());
        $this->assertSame('sukses', StatusUsulan::SkDitetapkan->nada());
        $this->assertSame('peringatan', StatusUsulan::PerluRevisi->nada());
        $this->assertSame('bahaya', StatusUsulan::Ditolak->nada());
        $this->assertSame('x-circle', StatusUsulan::Ditolak->ikon());

        foreach (StatusUsulan::cases() as $s) {
            $this->assertContains($s->nada(), ['netral', 'proses', 'sukses', 'peringatan', 'bahaya']);
        }
    }

    public function test_nada_status_akun(): void
    {
        $this->assertSame('sukses', StatusAkun::Terverifikasi->nada());
        $this->assertSame('peringatan', StatusAkun::PerluPerbaikan->nada());
        $this->assertSame('bahaya', StatusAkun::Ditolak->nada());
        $this->assertSame('proses', StatusAkun::MenungguVerifikasi->nada());
        $this->assertSame('clock', StatusAkun::MenungguVerifikasi->ikon());
    }
}
