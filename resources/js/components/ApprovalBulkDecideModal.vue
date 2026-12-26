<template>
  <div v-if="show" class="relative z-50">
    <ModalShell
      :title="`${isRejected ? 'Revisi' : 'Setujui'} ${items.length} laporan`"
      :subtitle="isRejected ? 'Tulis bagian yang perlu diperbaiki untuk setiap laporan. Catatan wajib.' : 'Catatan bersifat opsional untuk setiap laporan.'"
      size="lg"
      as-form
      @close="$emit('close')"
      @submit="handleSubmit"
    >
      <div v-if="items.length === 0" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center">
        <p class="font-medium text-slate-900">Tidak ada laporan yang dipilih</p>
        <p class="mt-1 text-sm text-slate-700">Tutup jendela ini, lalu pilih laporan dari daftar.</p>
      </div>

      <ul v-else class="space-y-3">
        <li v-for="item in items" :key="item.record_id" class="space-y-3 rounded-md border border-slate-300 p-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="break-words text-base font-semibold text-slate-900">{{ item.machine_name }}</p>
              <p class="text-sm text-slate-700">Teknisi: {{ item.technician_name ?? '-' }}, {{ formatDate(item.created_at) }}</p>
            </div>
            <button type="button" class="btn btn-ghost btn-icon-sm btn-icon-danger shrink-0" :aria-label="`Keluarkan ${item.machine_name} dari daftar`" :title="`Keluarkan ${item.machine_name} dari daftar`" @click="$emit('remove', item.record_id)">
              <X aria-hidden="true" />
            </button>
          </div>

          <button type="button" class="btn btn-secondary btn-sm px-3" :aria-expanded="isExpanded(item.record_id)" @click="toggleExpand(item.record_id)">
            <component :is="isExpanded(item.record_id) ? ChevronUp : ChevronDown" aria-hidden="true" />
            {{ isExpanded(item.record_id) ? 'Sembunyikan detail' : 'Lihat detail laporan' }}
          </button>

          <div v-if="isExpanded(item.record_id)" class="space-y-2 rounded-md bg-slate-50 p-3">
            <p v-if="detailLoading[item.record_id]" class="text-sm text-slate-700" role="status">Memuat detail laporan...</p>
            <p v-else-if="detailError[item.record_id]" class="text-sm font-medium text-red-700" role="alert">{{ detailError[item.record_id] }}</p>
            <template v-else-if="details[item.record_id]">
              <p v-if="details[item.record_id].notes" class="text-sm text-slate-900">
                <span class="font-semibold">Catatan laporan:</span> {{ details[item.record_id].notes }}
              </p>
              <ul v-if="details[item.record_id].actions?.length" class="space-y-1.5">
                <li v-for="(action, idx) in details[item.record_id].actions" :key="idx" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">{{ action.component_name }}</span>
                    <span class="badge" :class="action.action_type === 'replace' ? 'badge-red' : 'badge-blue'">{{ action.action_type === 'replace' ? 'Ganti' : 'Dicek' }}</span>
                    <span v-if="action.condition_after != null" class="text-slate-700">
                      Kondisi {{ action.condition_before ?? '-' }}% menjadi <span class="font-semibold text-slate-900">{{ action.condition_after }}%</span>
                    </span>
                  </div>
                  <p v-if="action.description" class="mt-0.5 text-slate-700">{{ action.description }}</p>
                </li>
              </ul>
              <p v-else class="text-sm text-slate-700">Laporan ini belum memuat komponen.</p>
            </template>
          </div>

          <div>
            <label :for="`bulk-note-${item.record_id}`" class="field-label">{{ isRejected ? 'Apa yang perlu diperbaiki (wajib)' : 'Catatan (opsional)' }}</label>
            <textarea
              :id="`bulk-note-${item.record_id}`"
              :value="notesMap[item.record_id] ?? ''"
              rows="2"
              class="field resize-none"
              :class="showErrors && noteError(item) ? 'border-red-700' : ''"
              :aria-invalid="!!(showErrors && noteError(item))"
              :placeholder="isRejected ? 'Tulis bagian yang perlu diperbaiki' : 'Tambahkan catatan jika perlu'"
              @input="setNote(item.record_id, $event.target.value)"
            ></textarea>
            <p v-if="showErrors && noteError(item)" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ noteError(item) }}</p>
          </div>

          <p v-if="errors[item.record_id]" class="rounded-md border border-red-300 bg-red-50 px-3 py-2 text-sm font-medium text-red-800" role="alert">
            Gagal diproses: {{ errors[item.record_id] }}
          </p>
        </li>
      </ul>

      <template #footer>
        <button type="button" class="btn btn-secondary px-4" @click="$emit('close')">Batal</button>
        <button type="submit" class="btn px-4" :class="isRejected ? 'btn-warning' : 'btn-success'" :disabled="loading || items.length === 0">
          <Loader2 v-if="loading" class="animate-spin" aria-hidden="true" />
          {{ loading ? 'Memproses...' : `${isRejected ? 'Kembalikan' : 'Setujui'} ${items.length} laporan` }}
        </button>
      </template>
    </ModalShell>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import axios from 'axios';
import { X, ChevronDown, ChevronUp, Loader2 } from 'lucide-vue-next';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  show: { type: Boolean, required: true },
  decision: { type: String, default: 'approved' },
  items: { type: Array, default: () => [] },
  errors: { type: Object, default: () => ({}) },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'remove']);

const isRejected = computed(() => props.decision === 'revision');
const notesMap = ref({});
const expandedIds = ref([]);
const details = ref({});
const detailLoading = ref({});
const detailError = ref({});
const showErrors = ref(false);

watch(() => props.show, (val) => {
  if (val) {
    notesMap.value = {};
    expandedIds.value = [];
    showErrors.value = false;
  }
});

const formatDate = (value) => (value ? new Date(value).toLocaleString('id-ID') : '-');

const setNote = (recordId, value) => {
  notesMap.value[recordId] = value;
};

// Catatan revisi wajib, minimal 3 karakter (sama dengan validasi backend).
const noteError = (item) => {
  if (!isRejected.value) return null;
  const text = (notesMap.value[item.record_id] ?? '').trim();
  if (!text) return 'Catatan revisi wajib diisi.';
  if (text.length < 3) return 'Catatan revisi minimal 3 karakter.';
  return null;
};

const isExpanded = recordId => expandedIds.value.includes(recordId);

const loadDetail = async (recordId) => {
  if (details.value[recordId] || detailLoading.value[recordId]) return;
  detailLoading.value[recordId] = true;
  detailError.value[recordId] = null;
  try {
    const res = await axios.get(`/api/approvals/${recordId}`);
    details.value[recordId] = res.data;
  } catch (e) {
    detailError.value[recordId] = e.response?.data?.message || 'Gagal memuat detail laporan.';
  } finally {
    detailLoading.value[recordId] = false;
  }
};

const toggleExpand = (recordId) => {
  if (isExpanded(recordId)) {
    expandedIds.value = expandedIds.value.filter(id => id !== recordId);
    return;
  }
  expandedIds.value = [...expandedIds.value, recordId];
  loadDetail(recordId);
};

const handleSubmit = () => {
  showErrors.value = true;
  if (props.items.length === 0 || props.items.some(item => noteError(item))) return;

  emit('submit', {
    decision: props.decision,
    items: props.items.map(item => ({
      record_id: item.record_id,
      notes: (notesMap.value[item.record_id] ?? '').trim() || null,
    })),
  });
};
</script>
