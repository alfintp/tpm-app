<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\User;
use App\Models\Role;
use App\Models\MaintenanceSchedule;
use App\Models\MachineUnlockRequest;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MachineController extends Controller
{
    public function index(Request $request)
    {
        $authUser = auth('sanctum')->user();
        $lite = $request->boolean('lite', false);

        if ($lite) {
            $query = Machine::with([
                'schedules:id,machine_id,schedule_type,interval_days,next_due_date,is_active',
                'schedules.occurrences:id,schedule_id,period_year,period_month,due_date,original_date,is_shifted',
            ])->withCount('components as components_count')
                ->select(['id', 'kode', 'name', 'kota', 'location', 'condition_pct', 'status', 'pic_mesin_id']);
        } else {
            $query = Machine::with([
                'schedules:id,machine_id,schedule_type,interval_days,next_due_date,is_active',
                'schedules.occurrences:id,schedule_id,period_year,period_month,due_date,original_date,is_shifted',
                'picMesin:id,full_name,email',
            ])->select([
                'id', 'kode', 'name', 'condition_pct', 'location', 'kota', 'import_order',
                'status', 'is_locked', 'pic_mesin_id', 'maintenance_duration',
                'unlock_status', 'unlock_approved_at', 'unlock_expires_at',
                DB::raw('(SELECT COUNT(*) FROM machine_components WHERE machine_components.machine_id = machines.id) as components_count'),
            ]);
        }

        // Filter machines by user's assigned city (unless city is 'both')
        if ($authUser && isset($authUser->city) && $authUser->city !== 'both') {
            $query->where('kota', $authUser->city);
        }

        if ($lite) {
            $machines = $query->get();
            $machineIds = $machines->pluck('id');
            $records = \App\Models\MaintenanceRecord::whereIn('machine_id', $machineIds)
                ->where('status', 'completed')
                ->select(['id', 'machine_id', 'schedule_id', 'technician_id', 'maintenance_date', 'scheduled_period_date', 'is_unscheduled', 'is_late', 'notes', 'status'])
                ->with([
                    'actions:id,record_id,machine_component_id,action_type,condition_before_pct,condition_after_pct,description',
                ])
                ->get()
                ->groupBy('machine_id');
            $machines->each(function ($machine) use ($records) {
                $machine->setRelation('records', $records->get($machine->id, collect()));
            });
            return response()->json($machines);
        }

        $machines = $query->get();
        $machineIds = $machines->pluck('id');

        [$monthStart, $monthEnd] = $this->resolveMonthRange($request->query('month'));
        $records = $this->monthRecords($machineIds, $monthStart, $monthEnd);

        $machines->each(function ($machine) use ($records) {
            $machine->setRelation('records', $records->get($machine->id, collect()));
        });

        return response()->json($machines);
    }

    /**
     * Lightweight endpoint: completed records of one month, keyed by machine id.
     * Lets the frontend switch months without reloading machines/schedules.
     */
    public function recordsByMonth(Request $request)
    {
        $request->validate(['month' => ['required', 'date_format:Y-m']]);

        $authUser = auth('sanctum')->user();
        $machineIds = Machine::query()
            ->when($authUser && isset($authUser->city) && $authUser->city !== 'both', fn ($q) => $q->where('kota', $authUser->city))
            ->pluck('id');

        [$monthStart, $monthEnd] = $this->resolveMonthRange($request->query('month'));

        return response()->json((object) $this->monthRecords($machineIds, $monthStart, $monthEnd)->all());
    }

    private function resolveMonthRange(?string $month): array
    {
        $today = \Carbon\Carbon::today();

        if ($month) {
            try {
                $start = \Carbon\Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
                return [$start, $start->copy()->endOfMonth()];
            } catch (\Exception $e) {
                // invalid format: fall through to current month
            }
        }

        return [$today->copy()->startOfMonth(), $today];
    }

    private function monthRecords($machineIds, $monthStart, $monthEnd)
    {
        return \App\Models\MaintenanceRecord::whereIn('machine_id', $machineIds)
            ->where('status', 'completed')
            ->where('maintenance_date', '>=', $monthStart->copy()->startOfDay())
            ->where('maintenance_date', '<=', $monthEnd->copy()->endOfDay())
            ->select(['id', 'machine_id', 'schedule_id', 'technician_id', 'maintenance_date', 'scheduled_period_date', 'is_unscheduled', 'is_late', 'notes', 'status'])
            ->with([
                'actions:id,record_id,machine_component_id,action_type,condition_before_pct,condition_after_pct',
                'actions.component:id,name',
                'latestApproval:id,record_id,decision,resolved_at',
                'technician:id,full_name',
            ])
            ->get()
            ->groupBy('machine_id');
    }

    /**
     * Check if the authenticated user is allowed to access a machine in a given city.
     * Admins/managers have full access. Technicians are restricted by their city.
     */
    private function canAccessMachineCity(?string $machineKota): bool
    {
        $user = auth('sanctum')->user();
        if (!$user) {
            return true;
        }
        // city 'both' means unrestricted
        if (($user->city ?? 'both') === 'both') {
            return true;
        }
        return $user->city === $machineKota;
    }

    public function show(Request $request, $id)
    {
        $machine = Machine::with([
            'schedules.occurrences',
            'components.indicators',
            'records.actions.component.indicators',
            'records.actions.indicatorValues',
            'records.technician',
            'records.approvals.approver',
            'records.latestApproval',
            'records.machine',
            'picMesin',
            'unlockRequester',
            'unlockApprover',
        ])->findOrFail($id);

        if (!$this->canAccessMachineCity($machine->kota)) {
            return response()->json(['message' => 'Akses ditolak. Mesin ini berada di luar kota yang ditugaskan kepada Anda.'], 403);
        }

        $payload = $machine->toArray();
        $payload['unlock_periods'] = $machine->unlockPeriods();

        return response()->json($payload);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $canAdd = $user->canData('machine.create');
        if (!$canAdd) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // Convert empty strings to null
        $input = $request->all();
        foreach (['pic_mesin_id', 'maintenance_duration'] as $field) {
            if (isset($input[$field]) && $input[$field] === '') {
                $input[$field] = null;
            }
        }

        $validated = validator($input, [
            'kode' => 'required|string|max:100|unique:machines,kode',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'condition_pct' => 'required|numeric|min:0|max:100',
            'location' => 'nullable|string|max:255',
            'kota' => 'required|string|in:pasuruan,sby',
            'status' => 'required|in:active,inactive,maintenance',
            'is_locked' => 'nullable|boolean',
            'pic_mesin_id' => 'nullable|uuid|exists:users,id',
            'maintenance_duration' => 'nullable|integer|min:1',
        ])->validate();

        // Append to the end of the import order for this machine's city so the
        // round-robin schedule generator distributes it fairly among working days.
        $maxOrder = (int) Machine::where('kota', $validated['kota'])->max('import_order');
        $validated['import_order'] = $maxOrder + 1;

        $machine = Machine::create($validated);

        ActivityLog::log('Tambah Mesin', "Menambahkan mesin baru: {$machine->name} di lokasi: " . ($machine->location ?? '-'));

        // Automatically create maintenance schedule if a frequency is provided.
        // The actual due date is computed by ScheduleOccurrenceGenerator from
        // import_order + interval_days, so next_due_date here is just a placeholder.
        if (!empty($validated['maintenance_duration'])) {
            MaintenanceSchedule::create([
                'machine_id' => $machine->id,
                'schedule_type' => 'preventive',
                'interval_days' => $validated['maintenance_duration'],
                'next_due_date' => now()->toDateString(),
                'is_active' => true,
            ]);

            app(\App\Services\ScheduleOccurrenceGenerator::class)->generateUpcomingForCity($machine->kota);
        }

        return response()->json($machine, 201);
    }

    public function bulkStore(Request $request)
    {
        if (!$request->user()->canData('machine.import')) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'machines' => 'required|array',
            'machines.*.kode' => 'required|string|max:100',
            'machines.*.name' => 'required|string|max:255',
            'machines.*.description' => 'nullable|string',
            'machines.*.condition_pct' => 'required|numeric|min:0|max:100',
            'machines.*.location' => 'nullable|string|max:255',
            'machines.*.kota' => 'required|string|in:pasuruan,sby',
            'machines.*.status' => 'required|in:active,inactive,maintenance',
            'machines.*.pic_email' => 'nullable|string|email',
            'machines.*.maintenance_duration' => 'nullable|integer|min:1',
        ]);

        $kodes = collect($request->machines)->pluck('kode')->toArray();
        // Check for duplicates in the uploaded array
        if (count($kodes) !== count(array_unique($kodes))) {
            return response()->json(['message' => 'Gagal mengimpor. Ada kode mesin ganda di dalam file Excel.'], 422);
        }

        // Check if any code already exists in DB
        $existingCodes = Machine::whereIn('kode', $kodes)->pluck('kode')->toArray();
        if (!empty($existingCodes)) {
            return response()->json([
                'message' => 'Gagal mengimpor. Kode mesin berikut sudah terdaftar di database: ' . implode(', ', $existingCodes),
                'existing_codes' => $existingCodes
            ], 422);
        }

        // Continue the import-order counter per city so newly imported rows are
        // appended after whatever machines already exist for that city.
        $counters = Machine::selectRaw('kota, MAX(import_order) as max_order')
            ->groupBy('kota')
            ->pluck('max_order', 'kota')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $createdCount = 0;
        $affectedCities = [];

        try {
            DB::transaction(function () use ($request, $counters, &$createdCount, &$affectedCities) {
                foreach ($request->machines as $item) {
                    // Find PIC by email
                    $picId = null;
                    if (!empty($item['pic_email'])) {
                        $picUser = User::where('email', $item['pic_email'])->first();
                        if ($picUser) {
                            $picId = $picUser->id;
                        }
                    }

                    $counters[$item['kota']] = ($counters[$item['kota']] ?? 0) + 1;
                    $affectedCities[$item['kota']] = true;

                    $machine = Machine::create([
                        'kode' => $item['kode'],
                        'name' => $item['name'],
                        'description' => $item['description'] ?? null,
                        'condition_pct' => $item['condition_pct'],
                        'location' => $item['location'] ?? null,
                        'kota' => $item['kota'],
                        'import_order' => $counters[$item['kota']],
                        'status' => $item['status'],
                        'pic_mesin_id' => $picId,
                        'maintenance_duration' => $item['maintenance_duration'] ?? null,
                    ]);

                    // Automatically create maintenance schedule if a frequency is provided.
                    // The actual due date is computed by ScheduleOccurrenceGenerator from
                    // import_order + interval_days, so next_due_date here is just a placeholder.
                    if (!empty($item['maintenance_duration'])) {
                        MaintenanceSchedule::create([
                            'machine_id' => $machine->id,
                            'schedule_type' => 'preventive',
                            'interval_days' => $item['maintenance_duration'],
                            'next_due_date' => now()->toDateString(),
                            'is_active' => true,
                        ]);
                    }
                    $createdCount++;
                }

                ActivityLog::log('Import Mesin', "Mengimpor {$createdCount} data mesin baru melalui Excel");
            }, 3);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal mengimpor data: ' . $e->getMessage()], 500);
        }

        $generator = app(\App\Services\ScheduleOccurrenceGenerator::class);
        foreach (array_keys($affectedCities) as $kota) {
            $generator->generateUpcomingForCity($kota);
        }

        return response()->json([
            'message' => "Berhasil mengimpor {$createdCount} mesin.",
            'count' => $createdCount
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        $canAdd = $user->canData('machine.edit');
        if (!$canAdd) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $machine = Machine::findOrFail($id);

        // Convert empty strings to null
        $input = $request->all();
        foreach (['pic_mesin_id', 'maintenance_duration'] as $field) {
            if (isset($input[$field]) && $input[$field] === '') {
                $input[$field] = null;
            }
        }

        $validated = validator($input, [
            'kode' => 'sometimes|required|string|max:100|unique:machines,kode,' . $machine->id,
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'condition_pct' => 'sometimes|required|numeric|min:0|max:100',
            'location' => 'nullable|string|max:255',
            'kota' => 'sometimes|required|string|in:pasuruan,sby',
            'status' => 'sometimes|required|in:active,inactive,maintenance',
            'is_locked' => 'nullable|boolean',
            'pic_mesin_id' => 'nullable|uuid|exists:users,id',
            'maintenance_duration' => 'nullable|integer|min:1',
        ])->validate();

        $machine->update($validated);
        $cityChanged = $machine->wasChanged('kota');

        ActivityLog::log('Edit Mesin', "Memperbarui data mesin: {$machine->name}");

        // Automatically update/create/delete maintenance schedule if the frequency is modified.
        // The actual due date is (re)computed by ScheduleOccurrenceGenerator from
        // import_order + interval_days, so next_due_date here is just a placeholder.
        if (array_key_exists('maintenance_duration', $validated)) {
            if (!empty($validated['maintenance_duration'])) {
                $schedule = MaintenanceSchedule::where('machine_id', $machine->id)
                    ->where('schedule_type', 'preventive')
                    ->first();

                $needsRegenerate = $cityChanged;
                if ($schedule) {
                    $schedule->update([
                        'interval_days' => $validated['maintenance_duration'],
                    ]);
                    // Rebuilding the whole city's occurrences is only needed when
                    // the frequency (or the city) actually changed.
                    $needsRegenerate = $needsRegenerate || $schedule->wasChanged('interval_days');
                } else {
                    $needsRegenerate = true;
                    $schedule = MaintenanceSchedule::create([
                        'machine_id' => $machine->id,
                        'schedule_type' => 'preventive',
                        'interval_days' => $validated['maintenance_duration'],
                        'next_due_date' => now()->toDateString(),
                        'is_active' => true,
                    ]);
                }

                if ($needsRegenerate) {
                    app(\App\Services\ScheduleOccurrenceGenerator::class)->regenerateForSchedule($schedule);
                }
            } else {
                // Explicitly set to null/empty — remove the preventive schedule
                MaintenanceSchedule::where('machine_id', $machine->id)
                    ->where('schedule_type', 'preventive')
                    ->delete();
            }
        }

        return response()->json($machine);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $canDelete = $user->canData('machine.delete');
        if (!$canDelete) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $machine = Machine::findOrFail($id);
        
        ActivityLog::log('Hapus Mesin', "Menghapus mesin: {$machine->name}");

        $machine->delete();
        return response()->json(null, 204);
    }

    public function getUsers()
    {
        $users = User::select('id', 'full_name', 'role')->get();
        return response()->json($users);
    }

    public function checkKode(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|max:100',
        ]);

        $exists = Machine::where('kode', $request->kode)->exists();

        return response()->json([
            'exists' => $exists,
            'kode' => $request->kode,
        ]);
    }

    public function requestUnlock(Request $request, $id)
    {
        $machine = Machine::findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'period_date' => 'required|date',
            'requested_period' => 'nullable|string|max:100',
        ], [
            'period_date.required' => 'Pilih jadwal yang ingin dibuka.',
        ]);

        MachineUnlockRequest::expireStale();

        $periodDate = \Carbon\Carbon::parse($validated['period_date'])->startOfDay();
        $schedule = $machine->schedules()->where('is_active', true)->first();
        $expiresAt = MachineUnlockRequest::expiryFor($periodDate);

        // Pengajuan hanya untuk jadwal bulan berjalan: bulan yang sudah lewat tidak bisa dibuka lagi.
        if ($expiresAt->lessThan(now())) {
            return response()->json(['message' => 'Jadwal ini sudah lewat bulannya dan tidak bisa dibuka lagi.'], 422);
        }

        $duplicate = MachineUnlockRequest::where('machine_id', $machine->id)
            ->whereDate('period_date', $periodDate->toDateString())
            ->where(fn ($q) => $q->where('status', 'pending')->orWhere(fn ($q2) => $q2->effectiveApproved()))
            ->exists();
        if ($duplicate) {
            return response()->json(['message' => 'Jadwal ini sudah punya pengajuan buka kunci yang masih berjalan.'], 409);
        }

        MachineUnlockRequest::create([
            'machine_id' => $machine->id,
            'schedule_id' => $schedule?->id,
            'requested_by_id' => $request->user()->id,
            'reason' => $validated['reason'],
            'requested_period' => $validated['requested_period'] ?? $periodDate->translatedFormat('d M Y'),
            'period_date' => $periodDate->toDateString(),
            'status' => 'pending',
            'expires_at' => $expiresAt,
        ]);

        $machine->update([
            'unlock_reason' => $validated['reason'],
            'unlock_requested_period' => $validated['requested_period'] ?? null,
            'unlock_requested_by_id' => $request->user()->id,
            'last_unlock_request_at' => now(),
        ]);
        $machine->refreshUnlockMirror();

        ActivityLog::log('Pengajuan Unlock', "Mengajukan buka kunci untuk mesin: {$machine->name} untuk jadwal: {$periodDate->toDateString()} dengan alasan: {$validated['reason']}");

        return response()->json([
            'message' => 'Pengajuan buka kunci terkirim. Menunggu persetujuan dan berlaku sampai akhir bulan jadwal.',
            'machine' => array_merge($machine->fresh()->load('unlockRequester')->toArray(), ['unlock_periods' => $machine->unlockPeriods()]),
        ]);
    }

    public function approveUnlock(Request $request, $id)
    {
        $user = $request->user();
        $canApproveUnlock = $user->role === 'admin' || \App\Models\Role::where('name', $user->role)->value('can_approve_unlock');
        if (!$canApproveUnlock) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $machine = Machine::findOrFail($id);

        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'request_id' => 'nullable|string',
            'notes' => $request->input('decision') === 'rejected' ? 'required|string|max:500' : 'nullable|string|max:500',
        ]);

        MachineUnlockRequest::expireStale();

        $query = MachineUnlockRequest::where('machine_id', $machine->id)->where('status', 'pending');
        if (!empty($validated['request_id'])) {
            $query->where('id', $validated['request_id']);
        }
        $unlockRequest = $query->latest()->first();

        if (!$unlockRequest) {
            return response()->json(['message' => 'Pengajuan ini sudah tidak menunggu keputusan (diputuskan atau kedaluwarsa di akhir bulan).'], 409);
        }

        $approved = $validated['decision'] === 'approved';
        $unlockRequest->update([
            'status' => $validated['decision'],
            'approved_by_id' => $user->id,
            'approved_at' => now(),
            'approval_notes' => $validated['notes'] ?? null,
            // Berlaku paling lama sampai akhir bulan jadwal.
            'expires_at' => $approved ? $unlockRequest->expires_at : null,
        ]);

        if ($approved) {
            $machine->update(['is_locked' => false]);
        }
        $machine->update([
            'unlock_approved_by_id' => $user->id,
            'unlock_approval_notes' => $validated['notes'] ?? null,
        ]);
        $machine->refreshUnlockMirror();

        $action = $approved ? 'Menyetujui' : 'Menolak';
        ActivityLog::log('Persetujuan Unlock', "{$action} pengajuan buka kunci untuk mesin: {$machine->name}");

        return response()->json([
            'message' => "Pengajuan buka kunci berhasil di-{$validated['decision']}.",
            'machine' => $machine->fresh(),
        ]);
    }

    public function unlockHistory(Request $request)
    {
        $user = $request->user();
        $canApproveUnlock = $user->role === 'admin' || \App\Models\Role::where('name', $user->role)->value('can_approve_unlock');
        if (!$canApproveUnlock) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        MachineUnlockRequest::expireStale();
        $query = MachineUnlockRequest::with(['machine', 'requester', 'approver']);

        // Filter by user's city unless city is 'both'
        if (isset($user->city) && $user->city !== 'both') {
            $query->whereHas('machine', function ($q) use ($user) {
                $q->where('kota', $user->city);
            });
        }

        $statusLabels = [
            'pending' => 'Menunggu Persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
        ];

        $all = $query->orderByDesc('created_at')->get();
        $usedKeys = $this->usedUnlockKeys($all);
        $requests = $all
            ->map(function ($r) use ($statusLabels, $usedKeys) {
                return [
                    'id'                       => $r->machine->id,
                    'unlock_request_id'        => $r->id,
                    'name'                     => $r->machine->name,
                    'kode'                     => $r->machine->kode,
                    'location'                 => $r->machine->location,
                    'kota'                     => $r->machine->kota,
                    'unlock_status'            => $status = $this->displayUnlockStatus($r, $usedKeys),
                    'unlock_status_label'      => $statusLabels[$status] ?? ucfirst($status),
                    'unlock_reason'            => $r->reason,
                    'unlock_requested_period'  => $r->requested_period,
                    'period_date'              => $r->period_date?->toDateString(),
                    'last_unlock_request_at'   => $r->created_at,
                    'unlock_expires_at'        => $r->expires_at,
                    'unlock_requested_by_id'   => $r->requested_by_id,
                    'requester_name'           => $r->requester?->full_name ?? '-',
                    'requester_role'           => $r->requester?->role ?? '-',
                    'unlock_approved_at'       => $r->approved_at,
                    'unlock_approval_notes'    => $r->approval_notes,
                    'approver_name'            => $r->approver?->full_name ?? '-',
                ];
            });

        return response()->json($requests);
    }

    /** Kunci "machine|tanggal periode" untuk pengajuan yang jadwalnya sudah dibuatkan laporan. */
    private function usedUnlockKeys($requests): array
    {
        $machineIds = $requests->pluck('machine_id')->unique()->all();
        if (!$machineIds) return [];
        return \App\Models\MaintenanceRecord::whereIn('machine_id', $machineIds)
            ->whereNotNull('scheduled_period_date')
            ->get(['machine_id', 'scheduled_period_date'])
            ->mapWithKeys(fn ($rec) => [$rec->machine_id . '|' . \Carbon\Carbon::parse($rec->scheduled_period_date)->toDateString() => true])
            ->all();
    }

    /** Pengajuan disetujui yang lewat masa berlaku dan tidak dipakai untuk membuat laporan tampil sebagai kedaluwarsa. */
    private function displayUnlockStatus(MachineUnlockRequest $r, array $usedKeys): string
    {
        if ($r->status === 'approved' && $r->expires_at && $r->expires_at->isPast()
            && !isset($usedKeys[$r->machine_id . '|' . $r->period_date?->toDateString()])) {
            return 'expired';
        }
        return $r->status;
    }

    public function myUnlockRequests(Request $request)
    {
        $userId = $request->user()->id;

        $statusLabels = [
            'pending' => 'Menunggu Persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
        ];

        MachineUnlockRequest::expireStale();
        $all = MachineUnlockRequest::with(['machine', 'approver'])
            ->where('requested_by_id', $userId)
            ->orderByDesc('created_at')
            ->get();
        $usedKeys = $this->usedUnlockKeys($all);
        $requests = $all
            ->map(function ($r) use ($statusLabels, $usedKeys) {
                return [
                    'id'                       => $r->machine->id,
                    'unlock_request_id'        => $r->id,
                    'name'                     => $r->machine->name,
                    'kode'                     => $r->machine->kode,
                    'location'                 => $r->machine->location,
                    'kota'                     => $r->machine->kota,
                    'unlock_status'            => $status = $this->displayUnlockStatus($r, $usedKeys),
                    'unlock_status_label'      => $statusLabels[$status] ?? ucfirst($status),
                    'unlock_reason'            => $r->reason,
                    'unlock_requested_period'  => $r->requested_period,
                    'period_date'              => $r->period_date?->toDateString(),
                    'last_unlock_request_at'   => $r->created_at,
                    'unlock_expires_at'        => $r->expires_at,
                    'unlock_approved_at'       => $r->approved_at,
                    'unlock_approval_notes'    => $r->approval_notes,
                    'approver_name'            => $r->approver?->full_name ?? '-',
                ];
            });

        return response()->json($requests);
    }
}
