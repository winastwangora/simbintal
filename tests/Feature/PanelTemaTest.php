<?php

namespace Tests\Feature;

use App\Filament\Support\AvatarInisial;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Support\Colors\Color;
use Tests\TestCase;

/** Tema panel admin dari warna web resmi Pemkab Tangerang; tanpa layanan pihak ketiga. */
class PanelTemaTest extends TestCase
{
    public function test_magenta_web_resmi_ada_di_palet_dan_tombol_kontras_aa(): void
    {
        $p = AdminPanelProvider::paletMagenta();

        $this->assertSame(Color::convertToOklch('#a72583'), $p[500], 'magenta web resmi');
        foreach ([500, 600, 700] as $shade) {
            $this->assertGreaterThanOrEqual(4.5, Color::calculateContrastRatio($p[$shade], $p[50]), "teks terang di atas shade {$shade}");
        }
    }

    public function test_avatar_dibuat_lokal_tanpa_mengirim_nama_ke_pihak_ketiga(): void
    {
        $url = (new AvatarInisial)->get(new User(['name' => 'Siti Aminah <b>']));

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $svg = base64_decode(substr($url, strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('>SA<', $svg);
        $this->assertStringNotContainsString('<b>', $svg);
        $this->assertSame(AvatarInisial::class, Filament::getPanel('admin')->getDefaultAvatarProvider());
    }

    public function test_font_panel_tidak_memakai_cdn_pihak_ketiga(): void
    {
        $this->assertSame(LocalFontProvider::class, Filament::getPanel('admin')->getFontProvider());
    }
}
