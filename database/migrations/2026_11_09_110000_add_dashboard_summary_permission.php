<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Izin "dashboard.summary" (rangkuman: kepatuhan, stok, aktivitas user, rekap).
 * Role yang sudah bisa approve diberi izin ini supaya tampilan mereka tidak berubah.
 * Admin tidak perlu diberi karena selalu lolos di canData().
 */
return new class extends Migration
{
    private const KEY = 'dashboard.summary';

    public function up(): void
    {
        DB::table('roles')->where('can_approve', 1)->get(['id', 'data_permissions'])
            ->each(function ($role) {
                $keys = json_decode((string) $role->data_permissions, true) ?: [];
                if (!in_array(self::KEY, $keys, true)) {
                    $keys[] = self::KEY;
                }
                DB::table('roles')->where('id', $role->id)->update([
                    'data_permissions' => json_encode(array_values($keys)),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('roles')->get(['id', 'data_permissions'])
            ->each(function ($role) {
                $keys = json_decode((string) $role->data_permissions, true);
                if (!is_array($keys) || !in_array(self::KEY, $keys, true)) {
                    return;
                }
                DB::table('roles')->where('id', $role->id)->update([
                    'data_permissions' => json_encode(array_values(array_diff($keys, [self::KEY]))),
                ]);
            });
    }
};
