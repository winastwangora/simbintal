<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Support\DibatasiWilayah;
use App\Modules\Wilayah\Support\WilayahScope;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** AUTH-05 / US-1.6: operator Desa A tidak melihat data Desa B; gagal tertutup. */
class CakupanWilayahTest extends TestCase
{
    use RefreshDatabase;

    private Kecamatan $kecA;

    private Kecamatan $kecB;

    private DesaKelurahan $desaA1;

    private DesaKelurahan $desaA2;

    private DesaKelurahan $desaB1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Notification::fake();

        Schema::create('uji_data', function ($t) {
            $t->id();
            $t->unsignedBigInteger('kecamatan_id');
            $t->unsignedBigInteger('desa_kelurahan_id');
            $t->unsignedBigInteger('pengguna_id')->nullable();
            $t->string('isi');
        });

        $this->kecA = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'A']);
        $this->kecB = Kecamatan::create(['kode_kemendagri' => '360302', 'nama' => 'B']);
        $this->desaA1 = DesaKelurahan::create(['kecamatan_id' => $this->kecA->id, 'kode_kemendagri' => '3603012001', 'nama' => 'A1', 'jenis' => 'desa']);
        $this->desaA2 = DesaKelurahan::create(['kecamatan_id' => $this->kecA->id, 'kode_kemendagri' => '3603012002', 'nama' => 'A2', 'jenis' => 'desa']);
        $this->desaB1 = DesaKelurahan::create(['kecamatan_id' => $this->kecB->id, 'kode_kemendagri' => '3603022001', 'nama' => 'B1', 'jenis' => 'desa']);

        UjiData::withoutGlobalScopes()->insert([
            ['kecamatan_id' => $this->kecA->id, 'desa_kelurahan_id' => $this->desaA1->id, 'pengguna_id' => 901, 'isi' => 'A1-satu'],
            ['kecamatan_id' => $this->kecA->id, 'desa_kelurahan_id' => $this->desaA1->id, 'pengguna_id' => 902, 'isi' => 'A1-dua'],
            ['kecamatan_id' => $this->kecA->id, 'desa_kelurahan_id' => $this->desaA2->id, 'pengguna_id' => 903, 'isi' => 'A2-satu'],
            ['kecamatan_id' => $this->kecB->id, 'desa_kelurahan_id' => $this->desaB1->id, 'pengguna_id' => 904, 'isi' => 'B1-satu'],
        ]);
    }

    private function petugas(string $peran, ?int $wilayah, string $email): User
    {
        $u = app(BuatAkunPetugas::class)->jalankan(['nama' => 'P', 'email' => $email, 'peran' => $peran, 'wilayah_id' => $wilayah]);

        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        return $u;
    }

    /** @return list<string> */
    private function terlihat(): array
    {
        return UjiData::orderBy('id')->pluck('isi')->all();
    }

    public function test_operator_desa_hanya_melihat_desanya(): void
    {
        $this->actingAs($this->petugas('operator_desa', $this->desaA1->id, 'o1@c.test'));

        $this->assertSame(['A1-satu', 'A1-dua'], $this->terlihat());
    }

    public function test_peran_kecamatan_melihat_seluruh_kecamatannya_saja(): void
    {
        foreach (['kasi_kecamatan', 'camat', 'mui_kecamatan'] as $i => $peran) {
            $this->actingAs($this->petugas($peran, $this->kecA->id, "k{$i}@c.test"));
            $this->assertSame(['A1-satu', 'A1-dua', 'A2-satu'], $this->terlihat(), $peran);
        }

        $this->actingAs($this->petugas('kasi_kecamatan', $this->kecB->id, 'kb@c.test'));
        $this->assertSame(['B1-satu'], $this->terlihat());
    }

    public function test_peran_kabupaten_melihat_semua(): void
    {
        foreach (['admin_kesra', 'mui_kabupaten', 'pimpinan'] as $i => $peran) {
            $this->actingAs($this->petugas($peran, null, "kab{$i}@c.test"));
            $this->assertCount(4, $this->terlihat(), $peran);
        }
    }

    public function test_pemohon_hanya_melihat_datanya_sendiri(): void
    {
        $u = User::factory()->create();
        $u->assignRole('pemohon');
        UjiData::withoutGlobalScopes()->where('isi', 'A2-satu')->update(['pengguna_id' => $u->id]);

        $this->actingAs($u);

        $this->assertSame(['A2-satu'], $this->terlihat());
    }

    public function test_gagal_tertutup_tamu_tanpa_peran_dan_wilayah_hilang(): void
    {
        // Tamu pada permintaan web.
        $this->assertSame([], $this->terlihat_web_tamu());

        // Pengguna tanpa peran apa pun.
        $this->actingAs(User::factory()->create());
        $this->assertSame([], $this->terlihat());

        // Operator desa yang wilayahnya terhapus/kosong tidak boleh jatuh menjadi "semua".
        $o = $this->petugas('operator_desa', $this->desaA1->id, 'o@c.test');
        $o->forceFill(['wilayah_type' => null, 'wilayah_id' => null])->save();
        $this->actingAs($o->fresh());
        $this->assertSame([], $this->terlihat());

        // Jenis cakupan tidak cocok dengan peran (operator_desa bercakupan kecamatan).
        $o->forceFill(['wilayah_type' => 'kecamatan', 'wilayah_id' => $this->kecA->id])->save();
        $this->actingAs($o->fresh());
        $this->assertSame([], $this->terlihat());
    }

    private function terlihat_web_tamu(): array
    {
        Route::get('/uji-cakupan-tamu', fn () => response()->json(UjiData::pluck('isi')))->middleware('web');

        return (array) $this->getJson('/uji-cakupan-tamu')->json();
    }

    public function test_proses_tanpa_pengguna_tertutup_dan_hanya_terbuka_jika_dilepas_eksplisit(): void
    {
        // Command/antrean tanpa pengguna tidak otomatis boleh membaca semua.
        $this->assertSame([], $this->terlihat());
        $this->assertCount(4, UjiData::withoutGlobalScope(WilayahScope::class)->get());

        $this->actingAs($this->petugas('operator_desa', $this->desaA1->id, 'o@c.test'));
        $this->assertCount(4, UjiData::withoutGlobalScope(WilayahScope::class)->get());
    }

    public function test_url_data_wilayah_lain_menghasilkan_404_bukan_403(): void
    {
        Route::get('/uji-cakupan/{data}', fn (int $data) => response()->json(UjiData::findOrFail($data)->isi))->middleware('web');

        $o = $this->petugas('operator_desa', $this->desaA1->id, 'o@c.test');
        $milikA = UjiData::withoutGlobalScopes()->where('isi', 'A1-satu')->value('id');
        $milikB = UjiData::withoutGlobalScopes()->where('isi', 'B1-satu')->value('id');

        $this->actingAs($o)->getJson("/uji-cakupan/{$milikA}")->assertOk();
        $this->actingAs($o)->getJson("/uji-cakupan/{$milikB}")->assertNotFound();
    }

    public function test_cakupan_berlaku_juga_pada_agregat_dan_relasi(): void
    {
        $this->actingAs($this->petugas('operator_desa', $this->desaA2->id, 'o@c.test'));

        $this->assertSame(1, UjiData::count());
        $this->assertSame(1, UjiData::query()->where('isi', 'like', '%satu')->count());
        $this->assertSame(0, UjiData::where('isi', 'B1-satu')->count());
        $this->assertNull(UjiData::where('isi', 'A1-satu')->first());
    }
}

class UjiData extends Model
{
    use DibatasiWilayah;

    protected $table = 'uji_data';

    public $timestamps = false;

    protected $guarded = [];

    protected static function wilayahKolom(): array
    {
        return ['kecamatan' => 'kecamatan_id', 'desa' => 'desa_kelurahan_id', 'pemohon' => 'pengguna_id'];
    }
}
