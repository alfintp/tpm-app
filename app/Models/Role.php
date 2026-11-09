<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Role extends Model
{
    use HasFactory, HasUuids;

    /**
     * Izin tambah/hapus data per bab. Satu-satunya sumber kebenaran daftar izin.
     */
    public const DATA_PERMISSIONS = [
        'machine.create', 'machine.import', 'machine.edit', 'machine.delete',
        'component.create', 'component.import', 'component.edit', 'component.delete',
        'stock.create', 'stock.import', 'stock.edit', 'stock.restock', 'stock.bulk_limit', 'stock.delete',
        'dashboard.summary', // lihat rangkuman dashboard: kepatuhan, stok, aktivitas user, rekap
    ];

    protected $fillable = [
        'name',
        'display_name',
        'can_approve',
        'can_report',
        'is_manager',
        'can_approve_unlock',
        'can_add_data',
        'can_delete_data',
        'data_permissions',
        'required_difficulties',
        'is_active',
    ];

    protected $casts = [
        'can_approve' => 'boolean',
        'can_report'  => 'boolean',
        'is_manager'  => 'boolean',
        'can_approve_unlock' => 'boolean',
        'can_add_data' => 'boolean',
        'can_delete_data' => 'boolean',
        'is_active'   => 'boolean',
        'required_difficulties' => 'array',
        'data_permissions' => 'array',
    ];

    public function hasDataPermission(string $key): bool
    {
        return in_array($key, $this->data_permissions ?? [], true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCanApprove($query)
    {
        return $query->where('can_approve', true);
    }

    public function scopeCanReport($query)
    {
        return $query->where('can_report', true);
    }
}
