<template>
  <Teleport to="body">
    <ModalShell v-if="show" :title="machine.name" :subtitle="subtitle" size="xl" @close="emit('close')">
      <div class="space-y-4">
        <!-- Ringkasan -->
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
            <dt class="text-sm text-slate-700">Kondisi mesin</dt>
            <dd class="mt-1 text-2xl font-bold leading-none" :class="conditionClass">{{ machine.condition_pct ?? 0 }}%</dd>
          </div>
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
            <dt class="text-sm text-slate-700">Total laporan</dt>
            <dd class="mt-1 text-2xl font-bold leading-none text-slate-900">{{ records.length }}</dd>
          </div>
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
            <dt class="text-sm text-slate-700">Ganti komponen</dt>
            <dd class="mt-1 text-2xl font-bold leading-none text-orange-800">{{ replacementActions.length }}</dd>
          </div>
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
            <dt class="text-sm text-slate-700">Komponen</dt>
            <dd class="mt-1 text-2xl font-bold leading-none text-slate-900">{{ components.length }}</dd>
          </div>
        </dl>

        <!-- Kondisi komponen (bisa dilipat) -->
        <section v-if="components.length" class="rounded-lg border border-slate-200" aria-labelledby="msm-components">
          <h3 id="msm-components" class="text-base font-semibold text-slate-900">
            <button
              type="button"
              class="flex min-h-11 w-full items-center justify-between gap-3 px-4 text-left"
              :aria-expanded="showComponents"
              @click="showComponents = !showComponents"
            >
              Kondisi Komponen
              <ChevronDown class="size-5 shrink-0 text-slate-600 transition-transform" :class="showComponents ? 'rotate-180' : ''" aria-hidden="true" />
            </button>
          </h3>
          <ul v-show="showComponents" class="space-y-3 border-t border-slate-200 px-4 py-3">
            <li v-for="component in components" :key="component.id" class="flex items-center gap-3">
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="truncate text-sm font-semibold text-slate-900">{{ component.name }}</span>
                  <span class="badge" :class="difficultyClass(component.difficulty)">{{ difficultyLabel(component.difficulty) }}</span>
                </div>
                <p v-if="component.specification" class="mt-0.5 truncate text-xs text-slate-600">{{ component.specification }}</p>
                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-sm bg-slate-200" role="img" :aria-label="`Kondisi ${component.last_condition_pct ?? 0} persen`">
                  <div class="h-full rounded-sm" :class="barClass(component.last_condition_pct)" :style="{ width: (component.last_condition_pct ?? 0) + '%' }"></div>
                </div>
              </div>
              <span class="w-12 shrink-0 text-right text-sm font-bold" :class="barTextClass(component.last_condition_pct)">{{ component.last_condition_pct ?? 0 }}%</span>
            </li>
          </ul>
        </section>

        <!-- Riwayat ganti komponen -->
        <section v-if="replacementActions.length" class="rounded-lg border border-slate-200 p-4" aria-labelledby="msm-replacements">
          <h3 id="msm-replacements" class="text-base font-semibold text-slate-900">Riwayat Ganti Komponen</h3>
          <ul class="mt-2 divide-y divide-slate-200">
            <li
              v-for="(item, idx) in replacementActions.slice(0, 10)"
              :key="idx"
              class="flex flex-col justify-between gap-0.5 py-2 sm:flex-row sm:items-center sm:gap-3"
            >
              <p class="text-sm">
                <span class="font-semibold text-slate-900">{{ item.component?.name ?? '-' }}</span>
                <span class="ml-2 text-slate-700">{{ formatDate(item.record.maintenance_date) }}</span>
              </p>
              <p class="text-sm text-slate-700">{{ item.record.technician?.full_name ?? '-' }}</p>
            </li>
          </ul>
        </section>

        <!-- Riwayat laporan -->
        <section v-if="records.length" class="rounded-lg border border-slate-200 p-4" aria-labelledby="msm-reports">
          <h3 id="msm-reports" class="text-base font-semibold text-slate-900">Riwayat Laporan</h3>
          <ul class="mt-2 divide-y divide-slate-200">
            <li v-for="record in recentRecords" :key="record.id">
              <button
                type="button"
                class="-mx-2 flex min-h-11 w-[calc(100%+1rem)] flex-col justify-between gap-1.5 rounded-md px-2 py-2 text-left transition-colors hover:bg-slate-50 sm:flex-row sm:items-center sm:gap-3"
                :aria-expanded="expandedReports.has(record.id)"
                @click="toggleReport(record.id)"
              >
                <span class="flex flex-wrap items-center gap-2">
                  <ChevronRight class="size-4 shrink-0 text-slate-600 transition-transform" :class="expandedReports.has(record.id) ? 'rotate-90' : ''" aria-hidden="true" />
                  <span class="text-sm font-semibold text-slate-900">{{ formatDate(record.maintenance_date) }}</span>
                  <span class="badge" :class="statusBadgeClass(record)">{{ statusLabel(record) }}</span>
                  <span v-if="record.is_late" class="badge badge-red">Terlambat</span>
                  <span v-if="record.is_unscheduled" class="badge badge-amber">Luar jadwal</span>
                </span>
                <span class="text-sm text-slate-700">
                  {{ actionCount(record, 'replace') }} ganti · {{ actionCount(record, 'inspect') }} dicek · {{ record.technician?.full_name ?? '-' }}
                </span>
              </button>

              <div v-if="expandedReports.has(record.id)" class="space-y-3 pb-3 pt-1">
                <dl class="grid grid-cols-2 gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-4">
                  <div>
                    <dt class="text-xs font-medium text-slate-700">Teknisi</dt>
                    <dd class="text-sm font-semibold text-slate-900">{{ record.technician?.full_name ?? '-' }}</dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium text-slate-700">Status</dt>
                    <dd class="text-sm font-semibold" :class="statusClass(record)">{{ statusLabel(record) }}</dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium text-slate-700">Kondisi</dt>
                    <dd class="text-sm font-semibold text-slate-900">{{ record.condition_before_pct ?? '-' }}% → {{ record.condition_after_pct ?? '-' }}%</dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium text-slate-700">Durasi</dt>
                    <dd class="text-sm font-semibold text-slate-900">{{ record.duration_minutes ? record.duration_minutes + ' menit' : '-' }}</dd>
                  </div>
                </dl>

                <p v-if="record.notes" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-800">
                  <span class="font-semibold">Catatan:</span> {{ record.notes }}
                </p>

                <div v-if="recordActions(record).length">
                  <p class="text-sm font-semibold text-slate-800">Komponen dicek</p>
                  <ul class="mt-1.5 space-y-2">
                    <li v-for="action in recordActions(record)" :key="action.id" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                      <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                          <p class="text-sm font-semibold text-slate-900">{{ action.component?.name ?? componentMap[action.machine_component_id]?.name ?? '-' }}</p>
                          <p v-if="action.component?.specification ?? componentMap[action.machine_component_id]?.specification" class="truncate text-xs text-slate-600">{{ action.component?.specification ?? componentMap[action.machine_component_id]?.specification }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                          <span class="badge" :class="action.action_type === 'replace' ? 'border-orange-200 bg-orange-50 text-orange-800' : 'badge-blue'">
                            {{ action.action_type === 'replace' ? 'Ganti' : 'Dicek' }}
                          </span>
                          <span v-if="action.condition_before_pct != null || action.condition_after_pct != null" class="text-sm font-semibold text-slate-800">
                            {{ action.condition_before_pct ?? '-' }}% → {{ action.condition_after_pct ?? '-' }}%
                          </span>
                        </div>
                      </div>

                      <ul v-if="action.indicator_values && action.indicator_values.length > 0" class="mt-2 space-y-1">
                        <li v-for="(iv, ivIdx) in action.indicator_values" :key="ivIdx" class="flex items-center gap-2 text-sm">
                          <span class="flex size-5 shrink-0 items-center justify-center rounded-sm" :class="iv.value ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'" aria-hidden="true">
                            <Check v-if="iv.value" class="size-4" />
                            <X v-else class="size-4" />
                          </span>
                          <span class="text-slate-800">{{ iv.indicator?.name ?? '-' }}</span>
                          <span class="font-semibold" :class="iv.value ? 'text-emerald-800' : 'text-red-800'">{{ iv.value ? 'OK' : 'Not OK' }}</span>
                        </li>
                      </ul>

                      <p v-if="action.description" class="mt-1.5 text-sm text-slate-700">{{ action.description }}</p>
                    </li>
                  </ul>
                </div>
              </div>
            </li>
          </ul>
        </section>

        <p v-if="!records.length" class="py-8 text-center text-sm text-slate-600">
          Belum ada laporan untuk mesin ini.
        </p>
      </div>

      <template #footer>
        <button type="button" class="btn btn-secondary" @click="emit('close')">Tutup</button>
        <button type="button" class="btn btn-primary" @click="router.visit(`/machine/${machine.id}`)">Lihat Detail Mesin</button>
      </template>
    </ModalShell>
  </Teleport>
</template>

<script setup>
import { ref, computed, reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { ChevronDown, ChevronRight, Check, X } from 'lucide-vue-next';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  machine: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['close']);

const showComponents = ref(true);
const expandedReports = reactive(new Set());
const fetchedComponents = ref([]);

watch(() => props.show, async (show) => {
  if (show && props.machine?.id) {
    fetchedComponents.value = [];
    try {
      const res = await axios.get(`/api/machines/${props.machine.id}/components`);
      fetchedComponents.value = res.data;
    } catch (e) {
      console.error('Failed to load components:', e);
    }
  }
});

const toggleReport = (id) => {
  if (expandedReports.has(id)) expandedReports.delete(id);
  else expandedReports.add(id);
};

const records = computed(() => [...(props.machine.records ?? [])].sort((a, b) => new Date(b.maintenance_date) - new Date(a.maintenance_date)));
const components = computed(() => fetchedComponents.value.length ? fetchedComponents.value : (props.machine.components ?? []));
const latestRecord = computed(() => records.value[0] ?? null);
const recentRecords = computed(() => records.value.slice(0, 10));

const recordActions = (record) => (record.actions ?? []).filter(a => a.action_type === 'inspect' || a.action_type === 'replace');

const componentMap = computed(() => {
  const map = {};
  for (const c of components.value) map[c.id] = c;
  return map;
});

const replacementActions = computed(() => {
  const items = [];
  for (const record of props.machine.records ?? []) {
    for (const action of record.actions ?? []) {
      if (action.action_type === 'replace') {
        const component = action.component ?? componentMap.value[action.machine_component_id] ?? { name: '-' };
        items.push({ record, action, component });
      }
    }
  }
  return items.sort((a, b) => new Date(b.record.maintenance_date) - new Date(a.record.maintenance_date));
});

const conditionClass = computed(() => {
  const pct = props.machine.condition_pct ?? 0;
  if (pct < 50) return 'text-red-800';
  if (pct < 80) return 'text-amber-800';
  return 'text-emerald-800';
});

const subtitle = computed(() => {
  const parts = [props.machine.location ?? '-'];
  if (props.machine.kota) parts.push(formatCity(props.machine.kota));
  return parts.join(' · ');
});

const formatCity = (kota) => {
  if (kota === 'sby') return 'Surabaya';
  if (kota === 'pasuruan') return 'Pasuruan';
  return kota ?? '-';
};

const formatDate = (date) => {
  if (!date) return '-';
  return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const difficultyLabel = (difficulty) => {
  if (!difficulty) return 'None';
  return difficulty.charAt(0).toUpperCase() + difficulty.slice(1);
};

const difficultyClass = (difficulty) => {
  if (difficulty === 'ringan') return 'badge-green';
  if (difficulty === 'sedang') return 'badge-amber';
  if (difficulty === 'berat') return 'badge-red';
  return 'badge-slate';
};

const barClass = (pct) => {
  const v = pct ?? 0;
  if (v < 50) return 'bg-red-700';
  if (v < 80) return 'bg-amber-700';
  return 'bg-emerald-700';
};

const barTextClass = (pct) => {
  const v = pct ?? 0;
  if (v < 50) return 'text-red-800';
  if (v < 80) return 'text-amber-800';
  return 'text-emerald-800';
};

// Revisi yang sudah dikerjakan pelapor kembali dihitung menunggu approver.
const getDecision = (record) => {
  const la = record.latest_approval;
  if (la?.decision === 'revision' && la.resolved_at) return null;
  return la?.decision ?? null;
};

const statusLabel = (record) => {
  const d = getDecision(record);
  if (d === 'approved') return 'Disetujui';
  if (d === 'rejected') return 'Ditolak';
  if (d === 'revision') return 'Perlu revisi';
  return 'Menunggu';
};

const statusClass = (record) => {
  const d = getDecision(record);
  if (d === 'approved') return 'text-emerald-800';
  if (d === 'rejected') return 'text-red-800';
  if (d === 'revision') return 'text-blue-800';
  return 'text-amber-800';
};

const statusBadgeClass = (record) => {
  const d = getDecision(record);
  if (d === 'approved') return 'badge-green';
  if (d === 'rejected') return 'badge-red';
  if (d === 'revision') return 'badge-blue';
  return 'badge-amber';
};

const actionCount = (record, type) => (record.actions ?? []).filter(a => a.action_type === type).length;
</script>

