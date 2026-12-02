<?php

namespace Tests\Feature;

use App\Modules\Audit\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_dapat_ditambah(): void
    {
        AuditLog::create(['aksi' => 'uji', 'entitas' => 'x', 'entitas_id' => '1']);

        $this->assertDatabaseCount('audit_log', 1);
    }

    public function test_audit_log_menolak_update_dan_delete(): void
    {
        $log = AuditLog::create(['aksi' => 'uji']);

        try {
            $log->update(['aksi' => 'ubah']);
            $this->fail('UPDATE harus ditolak');
        } catch (QueryException) {
            $this->assertSame('uji', $log->fresh()->aksi);
        }

        $this->expectException(QueryException::class);
        $log->delete();
    }
}
