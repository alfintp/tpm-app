<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class MachineUnlockRequest extends Model
{
    use HasUuids;

    protected $fillable = [
        'machine_id',
        'schedule_id',
        'requested_by_id',
        'reason',
        'requested_period',
        'period_date',
        'status',
        'approved_by_id',
        'approved_at',
        'approval_notes',
        'expires_at',
    ];

    protected $casts = [
        'period_date' => 'date',
        'approved_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Akhir bulan (WIB) dari tanggal jadwal, disimpan dalam zona waktu aplikasi.
     * Pengajuan buka kunci tidak pernah berlaku melewati bulan jadwalnya.
     */
    public static function expiryFor(\Carbon\Carbon|string $periodDate): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse($periodDate, 'Asia/Jakarta')->endOfMonth()->setTimezone(config('app.timezone'));
    }

    /** Pengajuan yang menunggu dan sudah lewat akhir bulan jadwalnya menjadi "expired". Dipanggil saat data dibaca. */
    public static function expireStale(): void
    {
        static::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);
    }

    /** Pengajuan disetujui yang masih berlaku. */
    public function scopeEffectiveApproved($query)
    {
        return $query->where('status', 'approved')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }
}
