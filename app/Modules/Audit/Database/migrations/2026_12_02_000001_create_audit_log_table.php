<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('aksi', 100)->index();
            $table->string('entitas', 100)->nullable();
            $table->string('entitas_id', 64)->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entitas', 'entitas_id']);
            $table->index('created_at');
        });

        // NAL-03: tabel append-only di tingkat basis data.
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared("CREATE TRIGGER audit_log_tolak_update BEFORE UPDATE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log bersifat append-only'");
            DB::unprepared("CREATE TRIGGER audit_log_tolak_delete BEFORE DELETE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_log bersifat append-only'");
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER audit_log_tolak_update BEFORE UPDATE ON audit_log BEGIN SELECT RAISE(ABORT, 'audit_log bersifat append-only'); END");
            DB::unprepared("CREATE TRIGGER audit_log_tolak_delete BEFORE DELETE ON audit_log BEGIN SELECT RAISE(ABORT, 'audit_log bersifat append-only'); END");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
