<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Approval extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'record_id',
        'approver_id',
        'step_order',
        'decision',
        'notes',
        'decided_at',
        'resolved_at',
        'flagged_component_ids',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
        'resolved_at' => 'datetime',
        'flagged_component_ids' => 'array',
    ];

    public function record()
    {
        return $this->belongsTo(MaintenanceRecord::class, 'record_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
