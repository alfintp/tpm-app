<template>
  <ModalShell v-if="show" title="Detail laporan" :subtitle="item?.machine_name" size="xl" @close="$emit('close')">
    <div class="space-y-4">
      <!-- Ringkasan laporan -->
      <dl class="grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
        <div>
          <dt class="text-sm text-slate-700">Mesin</dt>
          <dd class="text-base font-semibold text-slate-900">
            {{ item?.machine_name }}
            <span v-if="item?.machine_location" class="badge badge-slate ml-1 align-middle">{{ item.machine_location }}</span>
          </dd>
        </div>
        <div>
          <dt class="text-sm text-slate-700">Teknisi</dt>
          <dd class="text-base font-semibold text-slate-900">{{ item?.technician_name ?? '-' }}</dd>
        </div>
        <div>
          <dt class="text-sm text-slate-700">Tanggal laporan</dt>
          <dd class="text-base font-semibold text-slate-900">{{ formatDateTime(item?.created_at) }}</dd>
        </div>
        <div>
          <dt class="text-sm text-slate-700">Jadwal</dt>
          <dd>
            <span v-if="item?.is_unscheduled" class="badge badge-amber">Luar Jadwal</span>
            <span v-else-if="item?.is_late" class="badge badge-red">Terlambat</span>
            <span v-else class="badge badge-green">Sesuai Jadwal</span>
          </dd>
        </div>
        <div v-if="item?.start_time || item?.end_time">
          <dt class="text-sm text-slate-700">Jam kerja</dt>
          <dd class="text-base font-semibold text-slate-900">{{ formatTime(item.start_time) }} sampai {{ formatTime(item.end_time) }}</dd>
        </div>
        <div v-if="item?.duration_minutes">
          <dt class="text-sm text-slate-700">Durasi</dt>
          <dd class="text-base font-semibold text-slate-900">{{ formatDuration(item.duration_minutes) }}</dd>
        </div>
      </dl>

      <p v-if="item?.notes" class="rounded-md border border-slate-300 bg-slate-50 p-3 text-sm text-slate-900">
        <span class="font-semibold">Catatan teknisi:</span> {{ item.notes }}
      </p>

      <!-- Kelengkapan komponen -->
      <section v-if="componentStats" aria-labelledby="ad-stat-title">
        <h3 id="ad-stat-title" class="mb-2 text-base font-semibold text-slate-900">Kelengkapan komponen mesin</h3>
        <ul class="flex flex-wrap gap-2">
          <li class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
            Total komponen: <span class="font-bold">{{ componentStats.total_components }}</span>
          </li>
          <template v-for="roleStat in sortedComponentStats" :key="roleStat.role">
            <li v-if="roleStat.total > 0" class="flex items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
              {{ roleStat.display_name }}: <span class="font-bold">{{ roleStat.reported }}/{{ roleStat.total }}</span>
              <span class="badge" :class="roleStatBadge(roleStat)">{{ roleStatLabel(roleStat) }}</span>
            </li>
          </template>
        </ul>
      </section>

      <!-- Progres laporan bulan ini -->
      <section v-if="monthlyProgress" aria-labelledby="ad-month-title">
        <h3 id="ad-month-title" class="mb-2 text-base font-semibold text-slate-900">Progres laporan bulan ini</h3>
        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
          <li v-for="(period, idx) in monthlyProgress.periods" :key="idx" class="rounded-md border bg-white p-3"
            :class="period.is_report_period ? 'border-brand-gradation ring-2 ring-brand-gradation/30' : 'border-slate-300'">
            <div class="flex flex-wrap items-center justify-between gap-1">
              <span class="text-sm font-semibold text-slate-900">{{ period.label }}</span>
              <span v-if="period.is_report_period" class="badge badge-amber">Laporan ini</span>
            </div>
            <p class="text-sm text-slate-700">Jatuh tempo {{ formatDate(period.due_date) }}</p>
            <p class="mt-1 text-sm text-slate-900">Ringan: <span class="font-bold">{{ period.ringan.reported }}/{{ period.ringan.total }}</span></p>
            <p class="text-sm text-slate-900">Berat: <span class="font-bold">{{ period.berat.reported }}/{{ period.berat.total }}</span></p>
          </li>
        </ul>
      </section>

      <!-- Tindakan komponen -->
      <section aria-labelledby="ad-action-title" class="space-y-3">
        <h3 id="ad-action-title" class="text-base font-semibold text-slate-900">Tindakan pada komponen</h3>
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <SegmentTabs v-model="activeTab" :tabs="actionTabs" label="Jenis tindakan" :panel-id="panelId" />
          <div class="md:w-72">
            <label for="ad-search" class="sr-only">Cari nama komponen</label>
            <SearchInput v-model="searchQuery" input-id="ad-search" placeholder="Cari nama komponen" wrapper-class="max-w-none" />
          </div>
        </div>

        <div :id="panelId" role="tabpanel" :aria-labelledby="`${panelId}-tab-${activeTab}`">
          <p class="mb-2 text-sm text-slate-700" aria-live="polite">Menampilkan {{ filteredActions.length }} dari {{ item?.actions?.length ?? 0 }} tindakan</p>

          <p v-if="filteredActions.length === 0" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center text-sm text-slate-700">
            Tidak ada tindakan yang cocok. Ganti tab atau hapus kata pencarian.
          </p>

          <ul v-else class="space-y-2">
            <li v-for="(action, idx) in filteredActions" :key="idx" class="rounded-md border border-slate-300 bg-white p-3">
              <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="break-words text-base font-semibold text-slate-900">{{ action.component_name }}</p>
                  <p v-if="action.component_spec" class="break-words text-sm text-slate-700">{{ action.component_spec }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-1">
                  <span class="badge" :class="difficultyBadge(action.component_difficulty)">{{ difficultyLabel(action.component_difficulty) }}</span>
                  <span class="badge" :class="actionBadge(action.action_type)">{{ actionLabel(action.action_type) }}</span>
                </div>
              </div>

              <p class="mt-2 text-sm text-slate-900">
                Kondisi: {{ action.condition_before ?? '-' }}% menjadi
                <span class="font-bold">{{ action.condition_after ?? '-' }}%</span>
              </p>

              <ul v-if="action.indicator_values && action.indicator_values.length > 0" class="mt-2 space-y-1.5">
                <li v-for="(iv, ivIdx) in action.indicator_values" :key="ivIdx" class="text-sm">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="badge" :class="iv.value ? 'badge-green' : 'badge-red'">{{ iv.value ? 'OK' : 'Tidak OK' }}</span>
                    <span class="font-medium text-slate-900">{{ iv.indicator_name }}</span>
                  </div>
                  <p v-if="iv.indicator_description" class="mt-0.5 text-slate-700">{{ iv.indicator_description }}</p>
                </li>
              </ul>
              <p v-if="action.description" class="mt-2 text-sm text-slate-700">{{ action.description }}</p>
              <p v-else-if="!(action.indicator_values && action.indicator_values.length)" class="mt-2 text-sm text-slate-700">Tidak ada keterangan.</p>
            </li>
          </ul>
        </div>
      </section>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary px-4" @click="$emit('close')">Tutup</button>
      <template v-if="canDecide && item?.approval_status === 'pending'">
        <button type="button" class="btn btn-danger px-4" @click="$emit('decide', 'rejected')">Tolak laporan</button>
        <button type="button" class="btn btn-success px-4" @click="$emit('decide', 'approved')">Setujui laporan</button>
      </template>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, computed, watch, useId } from 'vue';
import ModalShell from './ModalShell.vue';
import SegmentTabs from './SegmentTabs.vue';
import SearchInput from './SearchInput.vue';

const props = defineProps({
  show:      { type: Boolean, required: true },
  item:      { type: Object,  default: null },
  canDecide: { type: Boolean, default: false },
});

defineEmits(['close', 'decide']);

const panelId = `ad-actions-${useId()}`;
const searchQuery = ref('');
const activeTab = ref('all');

const replaceCount = computed(() => (props.item?.actions ?? []).filter(a => a.action_type === 'replace').length);
const inspectCount = computed(() => (props.item?.actions ?? []).filter(a => a.action_type !== 'replace').length);

const actionTabs = computed(() => [
  { key: 'all',     label: `Semua (${props.item?.actions?.length ?? 0})` },
  { key: 'replace', label: `Penggantian (${replaceCount.value})` },
  { key: 'inspect', label: `Inspeksi (${inspectCount.value})` },
]);

const filteredActions = computed(() => {
  if (!props.item) return [];
  let list = props.item.actions ?? [];

  if (activeTab.value === 'replace') {
    list = list.filter(a => a.action_type === 'replace');
  } else if (activeTab.value === 'inspect') {
    list = list.filter(a => a.action_type !== 'replace');
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(a =>
      (a.component_name && a.component_name.toLowerCase().includes(q)) ||
      (a.description     && a.description.toLowerCase().includes(q))
    );
  }

  return list;
});

const formatDuration = (minutes) => {
  if (minutes === null || minutes === undefined) return '-';
  if (minutes < 60) return `${minutes} menit`;
  const h = Math.floor(minutes / 60);
  const rem = minutes % 60;
  return rem ? `${h} jam ${rem} menit` : `${h} jam`;
};

const formatTime = (timeStr) => {
  if (!timeStr) return '-';
  const parts = timeStr.split(':');
  if (parts.length >= 2) {
    return `${parts[0].padStart(2, '0')}:${parts[1].padStart(2, '0')}`;
  }
  return timeStr;
};

const formatDateTime = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  });
};

const formatDate = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const ACTION_LABELS = { replace: 'Ganti', repair: 'Perbaikan', inspect: 'Inspeksi', clean: 'Pembersihan', lubricate: 'Pelumasan' };
const actionLabel = (t) => ACTION_LABELS[t] ?? (t ? String(t) : '-');
const actionBadge = (t) => ({
  replace: 'badge-red', repair: 'badge-amber', inspect: 'badge-blue', clean: 'badge-green', lubricate: 'badge-slate',
}[t] ?? 'badge-slate');

const difficultyLabel = (d) => {
  if (!d) return 'Tanpa kategori';
  const s = String(d);
  return s.charAt(0).toUpperCase() + s.slice(1);
};
const difficultyBadge = (d) => ({ ringan: 'badge-green', sedang: 'badge-amber', berat: 'badge-red' }[d] ?? 'badge-slate');

const componentStats = computed(() => props.item?.component_stats ?? null);
const sortedComponentStats = computed(() => {
  if (!componentStats.value?.roles) return [];
  return [...componentStats.value.roles].sort((a) => (a.role === 'ringan' ? -1 : 1));
});
const monthlyProgress = computed(() => props.item?.monthly_progress ?? null);

const roleStatBadge = (stat) => {
  if (stat.total === 0) return 'badge-slate';
  if (stat.reported === 0) return 'badge-red';
  if (stat.reported >= stat.total) return 'badge-green';
  return 'badge-amber';
};

const roleStatLabel = (stat) => {
  if (stat.total === 0) return 'N/A';
  if (stat.reported === 0) return 'Belum';
  if (stat.reported >= stat.total) return 'Lengkap';
  return 'Sebagian';
};

watch(() => props.show, (val) => {
  if (!val) {
    searchQuery.value = '';
    activeTab.value = 'all';
  }
});
</script>
