<?php

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Hak akses tambahan R6 semula ditanam di peran admin_kesra sehingga tidak dapat dicabut per pengguna.
 * Admin Kesra yang sudah ada menerima hak itu sebagai izin langsung (perilaku tidak berubah), lalu hak itu
 * dilepas dari peran agar centang "Hak akses tambahan" benar-benar berlaku.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tabel = config('permission.table_names');
        $peran = DB::table($tabel['roles'])->where('name', 'admin_kesra')->where('guard_name', 'web')->value('id');
        $izin = DB::table($tabel['permissions'])->whereIn('name', PeranPetugas::HAK_TAMBAHAN)->where('guard_name', 'web')->pluck('id');

        if ($peran === null || $izin->isEmpty()) {
            return;
        }

        $jenis = (new User)->getMorphClass();
        $admin = DB::table($tabel['model_has_roles'])->where('role_id', $peran)->where('model_type', $jenis)->pluck('model_id');

        foreach ($admin as $id) {
            DB::table($tabel['model_has_permissions'])->insertOrIgnore(
                $izin->map(fn ($p) => ['permission_id' => $p, 'model_type' => $jenis, 'model_id' => $id])->all(),
            );
        }

        DB::table($tabel['role_has_permissions'])->where('role_id', $peran)->whereIn('permission_id', $izin)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Tidak dibalik: izin langsung yang sudah diubah Pengelola Akun tidak dapat dibedakan dari hasil migrasi.
    }
};
