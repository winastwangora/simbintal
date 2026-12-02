<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Livewire\Livewire;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak bergantung pada aset terbangun (manifest Vite).
        $this->withoutVite();

        // Keadaan statis Livewire (mis. penanda 'sudah merender komponen') terbawa antar tes dalam
        // satu proses dan menyuntik skrip ke halaman yang seharusnya bersih.
        Livewire::flushState();
    }
}
