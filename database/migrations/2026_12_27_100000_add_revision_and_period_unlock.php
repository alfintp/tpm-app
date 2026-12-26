<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hanya menambah: tidak ada tabel atau kolom yang dihapus, data lama tidak diubah.
 *
 * - approvals: keputusan baru "revision" (pengganti "rejected" untuk keputusan baru),
 *   resolved_at (kapan pembuat laporan selesai merevisi), flagged_component_ids (tanda komponen dari approver).
 * - machine_unlock_requests: pengajuan buka kunci terikat ke satu jadwal (schedule_id + period_date).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE approvals MODIFY decision ENUM('approved','rejected','pending','revision') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('approvals', function (Blueprint $table) {
            $table->timestamp('resolved_at')->nullable()->after('decided_at');
            $table->json('flagged_component_ids')->nullable()->after('notes');
        });

        Schema::table('machine_unlock_requests', function (Blueprint $table) {
            $table->uuid('schedule_id')->nullable()->after('machine_id');
            $table->date('period_date')->nullable()->after('requested_period');
            $table->index(['machine_id', 'period_date', 'status'], 'unlock_requests_period_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('machine_unlock_requests', function (Blueprint $table) {
            $table->dropIndex('unlock_requests_period_lookup');
            $table->dropColumn(['schedule_id', 'period_date']);
        });

        Schema::table('approvals', function (Blueprint $table) {
            $table->dropColumn(['resolved_at', 'flagged_component_ids']);
        });
    }
};
