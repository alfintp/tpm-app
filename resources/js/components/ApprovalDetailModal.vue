<template>
  <ModalShell v-if="show" title="Detail laporan" :subtitle="item?.machine_name" size="xl" @close="$emit('close')">
    <div class="space-y-4">
      <!-- Permintaan revisi yang sedang berjalan -->
      <div v-if="item?.approval_status === 'revision' || item?.approval_status === 'revision_expired'" class="rounded-md border p-3 text-sm" :class="item.approval_status === 'revision' ? 'border-blue-600 bg-blue-50 text-blue-900' : 'border-red-600 bg-red-50 text-red-900'" role="status">
        <p class="font-semibold">
          {{ item.approval_status === 'revision' ? 'Menunggu revisi dari teknisi' : 'Batas revisi sudah lewat' }}
          <span v-if="item.revision_deadline" class="font-normal">(batas {{ formatDate(item.revision_deadline) }})</span>
        </p>
        <p v-if="item.approval_notes" class="mt-1"><span class="font-semibold">Catatan approver:</span> {{ item.approval_notes }}</p>
      </div>

      <!-- Ringkasan laporan -->
      <dl class="grid grid-cols-2 gap-x-4 gap-y-2 lg:grid-cols-4">
        <div class="col-span-2 lg:col-span-1">
          <dt class="text-sm text-slate-700">Mesin</dt>
          <dd class="break-words text-base font-semibold text-slate-900">
            {{ item?.machine_name }}
            <span v-if="item?.machine_location" class="badge badge-slate ml-1 align-middle">{{ item.machine_location }}</span>
          </dd>
        </div>
        <div>
          <dt class="text-sm text-slate-700">Teknisi</dt>
          <dd class="text-base font-semibold text-slate-900">{{ item?.technician_name ?? '-' }}</dd>
        </div>
        <div>
          <dt class="text-sm text-slate-700">Dilaporkan</dt>
          <dd class="text-base font-semibold text-slate-900">{{ formatDateTime(item?.created_at) }}</dd>
        </div>
        <div>
          <dt class="text-sm text-slate-700">Jadwal</dt>
          <dd class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span v-if="item?.is_unscheduled" class="badge badge-amber">Luar jadwal</span>
            <span v-else-if="item?.is_late" class="badge badge-red">Terlambat</span>
            <span v-else class="badge badge-green">Tepat waktu</span>
            <span v-if="item?.start_time || item?.duration_minutes" class="text-sm text-slate-900">
              <template v-if="item.start_time">{{ formatTime(item.start_time) }} sampai {{ formatTime(item.end_time) }}</template>
              <template v-if="item.duration_minutes"> ({{ formatDuration(item.duration_minutes) }})</template>
            </span>
          </dd>
        </div>
      </dl>

      <p v-if="item?.notes" class="rounded-md border border-slate-300 bg-slate-50 p-3 text-sm text-slate-900">
        <span class="font-semibold">Catatan teknisi:</span> {{ item.notes }}
      </p>

      <!-- Hasil pengecekan: yang bermasalah di atas, yang normal diringkas satu baris -->
      <section aria-labelledby="ad-action-title" class="space-y-3">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
          <h3 id="ad-action-title" class="text-base font-semibold text-slate-900">Hasil pengecekan komponen</h3>
          <p class="text-sm text-slate-700">{{ summaryLine }}</p>
        </div>

        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <SegmentTabs v-model="activeTab" :tabs="actionTabs" label="Saring hasil pengecekan" :panel-id="panelId" />
          <div class="md:w-72">
            <label for="ad-search" class="sr-only">Cari nama komponen</label>
            <SearchInput v-model="searchQuery" input-id="ad-search" placeholder="Cari nama komponen" wrapper-class="max-w-none" />
          </div>
        </div>

        <!-- Semua tab dirender di sel grid yang sama. Tab nonaktif disembunyikan, jadi tinggi panel
             selalu mengikuti tab terbesar dan modal tidak berubah ukuran saat pindah tab. -->
        <div class="grid">
          <div
            v-for="tab in tabKeys"
            :key="tab"
            class="col-start-1 row-start-1"
            :class="activeTab === tab ? '' : 'invisible'"
            :id="activeTab === tab ? panelId : undefined"
            :role="activeTab === tab ? 'tabpanel' : undefined"
            :aria-labelledby="activeTab === tab ? `${panelId}-tab-${tab}` : undefined"
            :aria-hidden="activeTab === tab ? undefined : 'true'"
            :inert="activeTab === tab ? undefined : ''"
          >
            <p v-if="activeTab === tab" class="sr-only" aria-live="polite">Menampilkan {{ rowsFor(tab).length }} dari {{ rows.length }} komponen</p>

            <p v-if="rowsFor(tab).length === 0" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center text-sm text-slate-700">
              {{ emptyText(tab) }}
            </p>

            <ul v-else class="divide-y divide-slate-200 rounded-md border border-slate-300 bg-white">
              <li v-for="row in rowsFor(tab)" :key="row.key" class="px-3 py-2" :class="row.flagged ? 'bg-amber-50' : ''">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                  <component :is="row.notOk.length ? CircleX : Check" class="size-4 shrink-0" :class="row.notOk.length ? 'text-red-700' : 'text-emerald-700'" aria-hidden="true" />
                  <span class="min-w-0 break-words text-sm font-semibold text-slate-900">{{ row.action.component_name }}</span>
                  <span v-if="row.action.component_spec" class="min-w-0 break-words text-sm text-slate-700">{{ row.action.component_spec }}</span>
                  <span v-if="row.action.component_difficulty" class="badge capitalize" :class="difficultyBadge(row.action.component_difficulty)">{{ row.action.component_difficulty }}</span>
                  <span v-if="row.flagged" class="badge badge-amber">Ditandai approver</span>
                  <span v-if="row.replace" class="badge badge-red">Diganti</span>
                  <span v-if="row.notOk.length" class="badge badge-red">{{ row.notOk.length }} Tidak OK</span>
                  <span v-else-if="row.indicators.length" class="text-sm text-slate-700">Semua indikator OK</span>
                  <span v-if="row.conditionChanged" class="text-sm text-slate-900">
                    Kondisi {{ row.action.condition_before ?? '-' }}% menjadi <span class="font-bold">{{ row.action.condition_after ?? '-' }}%</span>
                  </span>
                  <button
                    v-if="row.indicators.length > row.notOk.length || hasAnyDescription(row)"
                    type="button"
                    class="ml-auto text-sm font-medium text-brand-brown underline underline-offset-2 hover:text-brand-gradation"
                    :aria-expanded="isOpen(row.key)"
                    @click="toggle(row.key)"
                  >
                    {{ isOpen(row.key) ? 'Sembunyikan indikator' : `Lihat ${row.indicators.length} indikator` }}
                  </button>
                </div>

                <!-- Indikator Tidak OK selalu terlihat; sisanya hanya saat dibuka -->
                <ul v-if="row.notOk.length || isOpen(row.key)" class="mt-1.5 space-y-1 pl-6">
                  <li v-for="(iv, ivIdx) in (isOpen(row.key) ? row.indicators : row.notOk)" :key="ivIdx" class="text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                      <span class="badge" :class="iv.value ? 'badge-green' : 'badge-red'">{{ iv.value ? 'OK' : 'Tidak OK' }}</span>
                      <span class="font-medium text-slate-900">{{ iv.indicator_name }}</span>
                    </div>
                    <p v-if="isOpen(row.key) && iv.indicator_description" class="mt-0.5 text-slate-700">{{ iv.indicator_description }}</p>
                  </li>
                </ul>
                <p v-if="row.action.description" class="mt-1 pl-6 text-sm text-slate-900"><span class="font-medium">Catatan:</span> {{ row.action.description }}</p>
              </li>
            </ul>
          </div>
        </div>
      </section>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary px-4" @click="$emit('close')">Tutup</button>
      <template v-if="canDecide && item?.approval_status === 'pending'">
        <button type="button" class="btn btn-warning px-4" @click="$emit('decide', 'revision')"><RotateCcw aria-hidden="true" /> Revisi</button>
        <button type="button" class="btn btn-success px-4" @click="$emit('decide', 'approved')">Setujui laporan</button>
      </template>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, computed, watch, useId } from 'vue';
import { Check, CircleX, RotateCcw } from 'lucide-vue-next';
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
const openRows = ref([]);

// Satu baris per komponen, dengan hitungan yang dipakai filter dan ringkasan.
const rows = computed(() => {
  const flagged = (props.item?.flagged_component_ids ?? []).map(String);
  return (props.item?.actions ?? []).map((action, idx) => {
    const indicators = action.indicator_values ?? [];
    const before = action.condition_before;
    const after = action.condition_after;
    return {
      key: `${action.component_id ?? 'c'}-${idx}`,
      action,
      indicators,
      notOk: indicators.filter(iv => !iv.value),
      replace: action.action_type === 'replace',
      hasNote: !!action.description,
      conditionChanged: before != null && after != null && Number(before) !== Number(after),
      flagged: flagged.includes(String(action.component_id)),
    };
  });
});

const count = (fn) => rows.value.filter(fn).length;

const actionTabs = computed(() => [
  { key: 'all', label: `Semua (${rows.value.length})` },
  { key: 'notok', label: 'Tidak OK', badge: count(r => r.notOk.length), badgeTone: 'red', badgeLabel: 'komponen bermasalah' },
  { key: 'replace', label: `Diganti (${count(r => r.replace)})` },
  { key: 'note', label: `Ada catatan (${count(r => r.hasNote)})` },
]);

const summaryLine = computed(() => {
  const total = rows.value.length;
  const bad = count(r => r.notOk.length);
  if (!total) return '';
  return bad ? `${total} komponen, ${bad} ada yang Tidak OK` : `${total} komponen, semua OK`;
});

const tabKeys = ['all', 'notok', 'replace', 'note'];

const rowsFor = (tab) => {
  let list = rows.value;
  if (tab === 'notok') list = list.filter(r => r.notOk.length);
  else if (tab === 'replace') list = list.filter(r => r.replace);
  else if (tab === 'note') list = list.filter(r => r.hasNote);

  const q = searchQuery.value.trim().toLowerCase();
  if (q) {
    list = list.filter(r =>
      (r.action.component_name ?? '').toLowerCase().includes(q) ||
      (r.action.description ?? '').toLowerCase().includes(q)
    );
  }
  // Yang bermasalah dan yang ditandai approver naik ke atas.
  return [...list].sort((a, b) => (b.flagged - a.flagged) || (b.notOk.length - a.notOk.length));
};

const emptyText = (tab) => {
  if (searchQuery.value.trim()) return 'Tidak ada komponen yang cocok dengan pencarian.';
  if (tab === 'notok') return 'Tidak ada indikator Tidak OK pada laporan ini.';
  if (tab === 'replace') return 'Tidak ada komponen yang diganti.';
  if (tab === 'note') return 'Tidak ada komponen dengan catatan.';
  return 'Laporan ini belum memuat komponen.';
};

const difficultyBadge = (d) => ({ ringan: 'badge-green', sedang: 'badge-amber', berat: 'badge-red' }[d] ?? 'badge-slate');

const isOpen = (key) => openRows.value.includes(key);
const toggle = (key) => {
  openRows.value = isOpen(key) ? openRows.value.filter(k => k !== key) : [...openRows.value, key];
};
const hasAnyDescription = (row) => row.indicators.some(iv => iv.indicator_description);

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

watch(() => props.show, (val) => {
  if (!val) {
    searchQuery.value = '';
    activeTab.value = 'all';
    openRows.value = [];
  }
});
</script>
