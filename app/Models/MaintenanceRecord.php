<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class MaintenanceRecord extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'machine_id',
        'technician_id',
        'schedule_id',
        'scheduled_period_date',
        'is_unscheduled',
        'is_late',
        'maintenance_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'condition_before_pct',
        'condition_after_pct',
        'notes',
        'status',
        'approval_flow_snapshot',
    ];

    protected $casts = [
        'maintenance_date' => 'datetime',
        'scheduled_period_date' => 'date',
        'is_unscheduled' => 'boolean',
        'is_late' => 'boolean',
        'approval_flow_snapshot' => 'array',
    ];

    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function schedule()
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'schedule_id');
    }

    public function actions()
    {
        return $this->hasMany(MaintenanceAction::class, 'record_id');
    }

    public function approvals()
    {
        return $this->hasMany(Approval::class, 'record_id')->orderBy('step_order');
    }

    /** Permintaan revisi yang belum diselesaikan pembuat laporan. */
    public function unresolvedRevision(): ?Approval
    {
        return $this->approvals->first(fn ($a) => $a->decision === 'revision' && $a->resolved_at === null);
    }

    /** Akhir bulan (WIB) dari jadwal laporan: batas waktu revisi. */
    public function revisionDeadline(): \Carbon\Carbon
    {
        $base = $this->scheduled_period_date ?? $this->maintenance_date;
        return \Carbon\Carbon::parse($base->toDateString(), 'Asia/Jakarta')->endOfMonth();
    }

    public function latestApproval()
    {
        // Revisi bisa memunculkan lebih dari satu baris pada tahap yang sama, jadi urutkan juga berdasarkan waktu putusan.
        return $this->hasOne(Approval::class, 'record_id')->orderByDesc('step_order')->orderByDesc('decided_at');
    }
}
