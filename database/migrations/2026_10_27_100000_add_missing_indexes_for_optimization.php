<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Index for maintenance_records queries (frequently filtered/joined)
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->index('machine_id');
            $table->index('technician_id');
            $table->index(['status', 'maintenance_date']);
        });

        // Index for approvals (frequently queried by approver)
        Schema::table('approvals', function (Blueprint $table) {
            $table->index('approver_id');
        });

        // Index for stock_usages (frequently filtered by stock and date range)
        Schema::table('stock_usages', function (Blueprint $table) {
            $table->index(['stock_id', 'used_at']);
            $table->index(['machine_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropIndex(['machine_id']);
            $table->dropIndex(['technician_id']);
            $table->dropIndex(['status', 'maintenance_date']);
        });

        Schema::table('approvals', function (Blueprint $table) {
            $table->dropIndex(['approver_id']);
        });

        Schema::table('stock_usages', function (Blueprint $table) {
            $table->dropIndex(['stock_id', 'used_at']);
            $table->dropIndex(['machine_id', 'used_at']);
        });
    }
};
