<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk query agregasi dashboard (Ringkasan, Aktivitas, Rekap).
 * Hanya menambah index; tidak mengubah data maupun struktur kolom.
 */
return new class extends Migration
{
    /** [tabel, nama index, definisi kolom] */
    private const INDEXES = [
        ['activity_logs', 'activity_logs_created_user_idx', '(created_at, user_id)'],
        // prefix 64 karakter pada kolom activity agar aman di MySQL/MariaDB lama
        ['activity_logs', 'activity_logs_activity_user_idx', '(activity(64), user_id, created_at)'],
        ['approvals', 'approvals_decided_at_idx', '(decided_at)'],
        ['schedule_occurrences', 'schedule_occurrences_due_date_idx', '(due_date)'],
        ['maintenance_records', 'mr_scheduled_period_idx', '(scheduled_period_date)'],
        ['maintenance_records', 'mr_created_at_idx', '(created_at)'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as [$table, $name, $columns]) {
            if (!Schema::hasTable($table) || $this->indexExists($table, $name)) {
                continue;
            }
            DB::statement("CREATE INDEX `{$name}` ON `{$table}` {$columns}");
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as [$table, $name]) {
            if (Schema::hasTable($table) && $this->indexExists($table, $name)) {
                DB::statement("DROP INDEX `{$name}` ON `{$table}`");
            }
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name]));
    }
};
