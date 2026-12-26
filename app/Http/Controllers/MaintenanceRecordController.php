<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceAction;
use App\Models\MaintenanceActionIndicator;
use App\Models\Machine;
use App\Models\MachineComponent;
use App\Models\ComponentIndicator;
use App\Models\MaintenanceSchedule;
use App\Models\ApprovalFlowStep;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Stock;
use App\Models\StockUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MaintenanceRecordController extends Controller
{
    public function index()
    {
        $records = MaintenanceRecord::with(['machine', 'technician', 'actions.component', 'actions.stock', 'approvals'])->get();
        return response()->json($records);
    }

    public function store(Request $request)
    {
        $authUser = $request->user();
        if ($authUser && $authUser->role !== 'admin') {
            $canReport = Role::active()->where('name', $authUser->role)->value('can_report');
            if (!$canReport) {
                return response()->json(['error' => 'Role Anda tidak memiliki izin untuk mengirim laporan.'], 403);
            }
        }

        $validated = $request->validate([
            'machine_id' => 'required|exists:machines,id',
            'technician_id' => 'nullable|exists:users,id',
            'schedule_id' => 'nullable|exists:maintenance_schedules,id',
            'scheduled_period_date' => 'nullable|date',
            'is_unscheduled' => 'nullable|boolean',
            'maintenance_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'duration_minutes' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'status' => 'required|in:planned,in_progress,completed,cancelled',
            'actions' => 'nullable|array',
            'actions.*.action_type' => 'required|in:repair,replace,inspect,clean,lubricate',
            'actions.*.machine_component_id' => 'required|exists:machine_components,id',
            'actions.*.condition_before_pct' => 'nullable|numeric|min:0|max:100',
            'actions.*.condition_after_pct' => 'nullable|numeric|min:0|max:100',
            'actions.*.description' => 'nullable|string',
            'actions.*.indicator_values' => 'nullable|array',
            'actions.*.indicator_values.*.component_indicator_id' => 'required|exists:component_indicators,id',
            'actions.*.indicator_values.*.value' => 'required|boolean',
            'actions.*.stock_id' => 'nullable|exists:stocks,id',
            'actions.*.stock_qty_used' => 'nullable|integer|min:1',
        ]);

        // Always use the authenticated user as the technician
        if ($request->user()) {
            $validated['technician_id'] = $request->user()->id;
        }

        // City-based access check
        $authUser = $request->user();
        $machine = Machine::with(['components', 'records' => function($q) {
            $q->where('status', 'completed');
        }])->find($validated['machine_id']);

        if (!$machine) {
            return response()->json(['error' => 'Mesin tidak ditemukan.'], 404);
        }

        if ($authUser && ($authUser->city ?? 'both') !== 'both') {
            if ($machine->kota !== $authUser->city) {
                return response()->json([
                    'error' => 'Akses ditolak. Anda tidak dapat membuat laporan untuk mesin di luar kota yang ditugaskan kepada Anda.'
                ], 403);
            }
        }

        // Kunci: jadwal terjadwal hanya bisa dilaporkan di jendela H-x sampai H+y miliknya sendiri
        // atau bila pengajuan buka kunci untuk jadwal itu disetujui dan belum kedaluwarsa.
        if ($authUser) {
            $isUnscheduledReport = (bool) ($validated['is_unscheduled'] ?? false);
            $open = $isUnscheduledReport || empty($validated['scheduled_period_date'])
                ? $machine->isOpenForMaintenance()
                : $machine->isPeriodOpen($validated['scheduled_period_date']);

            if (!$open) {
                return response()->json([
                    'message' => 'Jadwal ini terkunci. Laporan hanya dapat dibuat dalam periode jadwal maintenance, atau setelah pengajuan buka kunci disetujui.',
                    'error' => 'Jadwal ini terkunci. Laporan hanya dapat dibuat dalam periode jadwal maintenance, atau setelah pengajuan buka kunci disetujui.',
                ], 403);
            }
        }

        // Satu jadwal satu laporan lengkap. Laporan lama yang ditolak (sebelum sistem revisi) tidak menghalangi.
        if (empty($validated['is_unscheduled']) && !empty($validated['schedule_id']) && !empty($validated['scheduled_period_date'])) {
            $existing = MaintenanceRecord::where('machine_id', $machine->id)
                ->where('schedule_id', $validated['schedule_id'])
                ->whereDate('scheduled_period_date', $validated['scheduled_period_date'])
                ->where('is_unscheduled', false)
                ->where('status', 'completed')
                ->with('latestApproval')
                ->get()
                ->first(fn ($r) => $r->latestApproval?->decision !== 'rejected');
            if ($existing) {
                return response()->json(['message' => 'Laporan untuk jadwal ini sudah dikirim. Jika perlu perbaikan, tunggu permintaan revisi dari approver.'], 409);
            }

            $missing = $this->missingComponents($machine, $validated['actions'] ?? []);
            if ($missing !== null) {
                return response()->json(['message' => $missing], 422);
            }
        }

        $beforeVals = collect($validated['actions'] ?? [])->pluck('condition_before_pct')->filter();
        $afterVals = collect($validated['actions'] ?? [])->pluck('condition_after_pct')->filter();
        $recordData = collect($validated)->except('actions')->toArray();

        return DB::transaction(function () use ($validated, $authUser, $beforeVals, $afterVals, $recordData) {
            // Calculate overall before/after from actions
            $recordData['condition_before_pct'] = $beforeVals->count() ? round($beforeVals->avg(), 1) : null;
            $recordData['condition_after_pct'] = $afterVals->count() ? round($afterVals->avg(), 1) : null;

            $recordData['is_unscheduled'] = (bool) ($recordData['is_unscheduled'] ?? false);
            if ($recordData['is_unscheduled']) {
                $recordData['schedule_id'] = null;
                $recordData['scheduled_period_date'] = null;
            } elseif (empty($recordData['schedule_id']) || empty($recordData['scheduled_period_date'])) {
                return response()->json(['error' => 'Pilih periode jadwal untuk laporan terjadwal.'], 422);
            }

            // Calculate lateness against the selected immutable schedule period,
            // respecting the admin-configured grace period after the due date (H+y).
            $isLate = false;
            if (!$recordData['is_unscheduled']) {
                $window = \App\Models\MaintenanceWindowSetting::current();
                $dueDate = Carbon::parse($recordData['scheduled_period_date'])->startOfDay();
                $lateAfterDate = $dueDate->copy()->addDays($window->days_after);
                $maintenanceDate = Carbon::parse($recordData['maintenance_date'])->startOfDay();
                $isLate = $maintenanceDate->greaterThan($lateAfterDate);
            }
            $recordData['is_late'] = $isLate;

            // Snapshot approval flow for this report so future flow changes only affect new reports
            // Semua pelapor memakai satu alur (grup 'default', ditampilkan sebagai "TPM").
            $flowSteps = ApprovalFlowStep::active()
                ->where('reporter_role', 'default')
                ->ordered()
                ->get();
            $recordData['approval_flow_snapshot'] = $flowSteps->map(fn ($s) => [
                'id' => $s->id,
                'reporter_role' => $s->reporter_role,
                'role' => $s->role,
                'step_order' => $s->step_order,
                'is_active' => $s->is_active,
            ])->values()->toArray();

            $record = MaintenanceRecord::create($recordData);

            $machine = Machine::find($record->machine_id);
            $machineName = $machine ? $machine->name : 'Mesin';
            ActivityLog::log('Kirim Laporan', "Mengirimkan laporan maintenance untuk mesin: {$machineName} dengan status: " . strtoupper($record->status));

            $this->createActions($record, $validated['actions'] ?? []);

            return response()->json($record->load(['actions.component', 'actions.stock', 'actions.indicatorValues.indicator']), 201);
        }, 3);
    }

    /**
     * Laporan terjadwal wajib mencakup semua komponen mesin, dan tiap komponen wajib punya
     * hasil OK atau Tidak OK untuk semua indikatornya. Mengembalikan pesan galat, atau null bila lengkap.
     */
    private function missingComponents(Machine $machine, array $actions): ?string
    {
        $components = $machine->components()->with('indicators:id,machine_component_id')->get();
        $byComponent = collect($actions)->keyBy('machine_component_id');
        $missing = [];

        foreach ($components as $component) {
            $action = $byComponent->get($component->id);
            if (!$action) {
                $missing[] = $component->name;
                continue;
            }
            $expected = $component->indicators->pluck('id')->all();
            if (!empty($expected)) {
                $given = collect($action['indicator_values'] ?? [])->pluck('component_indicator_id')->all();
                if (array_diff($expected, $given)) {
                    $missing[] = $component->name;
                }
            }
        }

        if (empty($missing)) {
            return null;
        }

        $preview = implode(', ', array_slice($missing, 0, 5));
        $more = count($missing) > 5 ? ' dan ' . (count($missing) - 5) . ' lainnya' : '';
        return count($missing) . ' komponen belum diisi: ' . $preview . $more . '. Semua komponen wajib diisi OK atau Tidak OK sebelum laporan dikirim.';
    }

    private function createActions(MaintenanceRecord $record, array $actions): void
    {
        foreach ($actions as $actionData) {
            $indicatorValues = $actionData['indicator_values'] ?? [];
            unset($actionData['indicator_values']);

            // Kondisi akhir dihitung dari indikator bila ada
            if (!empty($indicatorValues)) {
                $trueCount = collect($indicatorValues)->where('value', true)->count();
                $totalCount = count($indicatorValues);
                $actionData['condition_after_pct'] = $totalCount > 0
                    ? round(($trueCount / $totalCount) * 100, 1)
                    : ($actionData['condition_after_pct'] ?? null);
            }

            $action = $record->actions()->create($actionData);

            foreach ($indicatorValues as $indicatorValue) {
                $action->indicatorValues()->create($indicatorValue);
            }

            // Kurangi stok bila ini penggantian dengan stok terpilih
            if (!empty($actionData['stock_id']) && !empty($actionData['stock_qty_used'])) {
                $stock = Stock::find($actionData['stock_id']);
                if ($stock && $stock->quantity >= $actionData['stock_qty_used']) {
                    $stock->decrement('quantity', $actionData['stock_qty_used']);

                    StockUsage::create([
                        'stock_id' => $stock->id,
                        'maintenance_action_id' => $action->id,
                        'maintenance_record_id' => $record->id,
                        'machine_id' => $record->machine_id,
                        'machine_component_id' => $actionData['machine_component_id'] ?? null,
                        'quantity_used' => $actionData['stock_qty_used'],
                        'used_at' => Carbon::parse($record->maintenance_date)->toDateString(),
                        'technician_id' => $record->technician_id,
                    ]);

                    if ($stock->fresh()->quantity <= $stock->limit_qty) {
                        ActivityLog::log('Peringatan Stok Menipis', "Stok {$stock->name} ({$stock->code}) menipis: {$stock->fresh()->quantity} {$stock->unit} tersisa (limit: {$stock->limit_qty})");
                    }
                }
            }

            // Kondisi komponen dan mesin baru diperbarui setelah approval terakhir.
        }
    }

    /**
     * Pembuat laporan mengisi ulang laporan yang diminta revisi. Semua komponen boleh diubah.
     * Laporan kembali ke tahap approval yang meminta revisi.
     */
    public function revise(Request $request, $id)
    {
        $authUser = $request->user();
        $record = MaintenanceRecord::with(['machine', 'approvals', 'actions'])->findOrFail($id);

        if (!$authUser || $record->technician_id !== $authUser->id) {
            return response()->json(['message' => 'Hanya pembuat laporan yang dapat merevisi laporan ini.'], 403);
        }

        $pending = $record->unresolvedRevision();
        if (!$pending) {
            return response()->json(['message' => 'Laporan ini tidak sedang diminta revisi.'], 409);
        }

        $deadline = $record->revisionDeadline();
        if (now()->greaterThan($deadline)) {
            return response()->json(['message' => 'Tenggat revisi (akhir bulan jadwal) sudah lewat. Laporan ini tidak bisa direvisi lagi.'], 422);
        }

        $validated = $request->validate([
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'duration_minutes' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'actions' => 'required|array|min:1',
            'actions.*.action_type' => 'required|in:repair,replace,inspect,clean,lubricate',
            'actions.*.machine_component_id' => 'required|exists:machine_components,id',
            'actions.*.condition_before_pct' => 'nullable|numeric|min:0|max:100',
            'actions.*.condition_after_pct' => 'nullable|numeric|min:0|max:100',
            'actions.*.description' => 'nullable|string',
            'actions.*.indicator_values' => 'nullable|array',
            'actions.*.indicator_values.*.component_indicator_id' => 'required|exists:component_indicators,id',
            'actions.*.indicator_values.*.value' => 'required|boolean',
            'actions.*.stock_id' => 'nullable|exists:stocks,id',
            'actions.*.stock_qty_used' => 'nullable|integer|min:1',
        ]);

        if (!$record->is_unscheduled) {
            $missing = $this->missingComponents($record->machine, $validated['actions']);
            if ($missing !== null) {
                return response()->json(['message' => $missing], 422);
            }
        }

        return DB::transaction(function () use ($record, $validated, $pending, $authUser) {
            // Kembalikan stok dari isian lama sebelum isian baru dihitung.
            foreach (StockUsage::where('maintenance_record_id', $record->id)->get() as $usage) {
                Stock::where('id', $usage->stock_id)->increment('quantity', $usage->quantity_used);
                $usage->delete();
            }
            foreach ($record->actions as $old) {
                $old->indicatorValues()->delete();
                $old->delete();
            }

            $before = collect($validated['actions'])->pluck('condition_before_pct')->filter();
            $record->update([
                'start_time' => $validated['start_time'] ?? $record->start_time,
                'end_time' => $validated['end_time'] ?? $record->end_time,
                'duration_minutes' => $validated['duration_minutes'] ?? $record->duration_minutes,
                'notes' => $validated['notes'] ?? $record->notes,
                'condition_before_pct' => $before->count() ? round($before->avg(), 1) : $record->condition_before_pct,
            ]);

            $this->createActions($record, $validated['actions']);

            $after = $record->fresh()->actions()->pluck('condition_after_pct')->filter();
            $record->update(['condition_after_pct' => $after->count() ? round($after->avg(), 1) : null]);

            $pending->update(['resolved_at' => now()]);

            ActivityLog::log('Revisi Laporan', "Mengirim ulang laporan hasil revisi untuk mesin: " . ($record->machine?->name ?? 'Mesin') . " ke tahap {$pending->step_order}");

            return response()->json($record->fresh()->load(['actions.component', 'actions.indicatorValues.indicator']));
        }, 3);
    }

    public function show($id)
    {
        $record = MaintenanceRecord::with([
            'machine', 'technician', 'actions.component', 'actions.stock', 'actions.indicatorValues.indicator', 'approvals', 'schedule'
        ])->findOrFail($id);
        return response()->json($record);
    }
}
