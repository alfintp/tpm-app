<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ADD_KEYS = [
        'machine.create', 'machine.import', 'machine.edit',
        'component.create', 'component.import', 'component.edit',
        'stock.create', 'stock.import', 'stock.edit', 'stock.restock', 'stock.bulk_limit',
    ];

    private const DELETE_KEYS = [
        'machine.delete', 'component.delete', 'stock.delete',
    ];

    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->json('data_permissions')->nullable()->after('can_delete_data');
        });

        // Backfill dari flag lama supaya perilaku role yang sudah ada tidak berubah.
        DB::table('roles')->orderBy('id')->each(function ($role) {
            $keys = [];
            if ($role->can_add_data) {
                $keys = array_merge($keys, self::ADD_KEYS);
            }
            if ($role->can_delete_data) {
                $keys = array_merge($keys, self::DELETE_KEYS);
            }

            DB::table('roles')->where('id', $role->id)->update([
                'data_permissions' => json_encode(array_values(array_unique($keys))),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('data_permissions');
        });
    }
};
