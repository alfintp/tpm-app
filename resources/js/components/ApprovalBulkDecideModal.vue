<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="$emit('close')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl max-h-[85vh] relative z-10 flex flex-col overflow-hidden">

      <!-- Header -->
      <div class="p-6 border-b border-slate-100 flex items-start justify-between gap-4">
        <div>
          <h3 class="text-lg font-bold text-slate-800">{{ isRejected ? 'Tolak' : 'Setujui' }} {{ items.length }} Laporan</h3>
          <p class="text-xs text-slate-500 mt-1">
            Isi catatan per laporan. {{ isRejected ? 'Catatan wajib diisi untuk setiap penolakan.' : 'Catatan bersifat opsional.' }}
          </p>
        </div>
        <button @click="$emit('close')" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer transition-colors" title="Tutup">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- List -->
      <div class="flex-1 overflow-y-auto p-6 space-y-3">
        <p v-if="items.length === 0" class="text-sm text-slate-500 text-center py-8">Tidak ada laporan yang dipilih.</p>

        <div v-for="item in items" :key="item.record_id" class="rounded-2xl border border-slate-200 p-4 space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="font-semibold text-slate-800 text-sm truncate">{{ item.machine_name }}</p>
              <p class="text-xs text-slate-500">Teknisi: {{ item.technician_name ?? '-' }} &bull; {{ formatDate(item.created_at) }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
              <button
                @click="toggleExpand(item.record_id)"
                class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 text-xs font-bold cursor-pointer transition-colors"
              >
                {{ isExpanded(item.record_id) ? 'Sembunyikan' : 'Lihat detail' }}
              </button>
              <button
                @click="$emit('remove', item.record_id)"
                class="p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg cursor-pointer transition-colors"
                title="Keluarkan dari daftar"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
            </div>
          </div>

          <!-- Detail dropdown -->
          <div v-if="isExpanded(item.record_id)" class="bg-slate-50 rounded-xl p-3 space-y-2">
            <p v-if="detailLoading[item.record_id]" class="text-xs text-slate-500">Memuat detail laporan...</p>
            <p v-else-if="detailError[item.record_id]" class="text-xs text-red-600">{{ detailError[item.record_id] }}</p>
            <template v-else-if="details[item.record_id]">
              <p v-if="details[item.record_id].notes" class="text-xs text-slate-600">
                <span class="font-semibold">Catatan laporan:</span> {{ details[item.record_id].notes }}
              </p>
              <ul v-if="details[item.record_id].actions?.length" class="space-y-1.5">
                <li
                  v-for="(action, idx) in details[item.record_id].actions"
                  :key="idx"
                  class="bg-white rounded-lg border border-slate-100 px-3 py-2 text-xs text-slate-700"
                >
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-semibold">{{ action.component_name }}</span>
                    <span
                      class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded"
                      :class="action.action_type === 'replace' ? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700'"
                    >{{ action.action_type === 'replace' ? 'Ganti' : 'Inspeksi' }}</span>
                    <span v-if="action.condition_after != null" class="text-slate-500">
                      Kondisi {{ action.condition_before ?? '-' }}% &rarr; <span class="font-bold text-indigo-600">{{ action.condition_after }}%</span>
                    </span>
                  </div>
                  <p v-if="action.description" class="text-slate-500 mt-0.5">{{ action.description }}</p>
                </li>
              </ul>
              <p v-else class="text-xs text-slate-500">Tidak ada tindakan pada laporan ini.</p>
            </template>
          </div>

          <!-- Note -->
          <div class="space-y-1">
            <label class="text-xs font-semibold text-slate-600">Catatan {{ isRejected ? '*' : '(opsional)' }}</label>
            <textarea
              :value="notesMap[item.record_id] ?? ''"
              @input="setNote(item.record_id, $event.target.value)"
              rows="2"
              :placeholder="isRejected ? 'Wajib: alasan penolakan...' : 'Tambahkan catatan (opsional)'"
              class="w-full rounded-xl border px-3 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-brown resize-none"
              :class="showErrors && noteError(item) ? 'border-red-400 ring-1 ring-red-400' : 'border-slate-200'"
            ></textarea>
            <p v-if="showErrors && noteError(item)" class="text-xs text-red-500 font-medium">{{ noteError(item) }}</p>
          </div>

          <!-- Server error for this record -->
          <p v-if="errors[item.record_id]" class="text-xs text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2">
            Gagal diproses: {{ errors[item.record_id] }}
          </p>
        </div>
      </div>

      <!-- Footer -->
      <div class="p-6 border-t border-slate-100 flex justify-end gap-3">
        <button
          @click="$emit('close')"
          class="px-5 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer text-sm"
        >Batal</button>
        <button
          @click="handleSubmit"
          :disabled="loading || items.length === 0"
          :class="isRejected ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'"
          class="px-5 py-2.5 rounded-xl font-medium text-white transition-colors shadow-sm cursor-pointer disabled:opacity-70 text-sm flex items-center gap-2"
        >
          <svg v-if="loading" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
          </svg>
          {{ isRejected ? 'Tolak' : 'Setujui' }} {{ items.length }} Laporan
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
  show: { type: Boolean, required: true },
  decision: { type: String, default: 'approved' },
  items: { type: Array, default: () => [] },
  errors: { type: Object, default: () => ({}) },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'remove']);

const isRejected = computed(() => props.decision === 'rejected');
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

// Alasan penolakan wajib, minimal 3 karakter (sama dengan validasi backend).
const noteError = (item) => {
  if (!isRejected.value) return null;
  const text = (notesMap.value[item.record_id] ?? '').trim();
  if (!text) return 'Alasan penolakan wajib diisi.';
  if (text.length < 3) return 'Alasan penolakan minimal 3 karakter.';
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
