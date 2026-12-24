<template>
  <ModalShell v-if="show && machine" title="Kirim laporan" :subtitle="machine.name" size="md" as-form @close="emit('close')" @submit="emit('submit')">
    <div class="space-y-4">
      <dl class="divide-y divide-slate-200 rounded-md border border-slate-300 text-sm">
        <div class="flex justify-between gap-4 px-3 py-2"><dt class="text-slate-700">Jadwal</dt><dd class="text-right font-medium text-slate-900">{{ scheduleLabel }}</dd></div>
        <div class="flex justify-between gap-4 px-3 py-2"><dt class="text-slate-700">Status</dt><dd class="text-right font-semibold" :class="scheduleClass || 'text-slate-900'">{{ scheduleStatus }}</dd></div>
        <div class="flex justify-between gap-4 px-3 py-2"><dt class="text-slate-700">Komponen ringan</dt><dd class="font-semibold text-slate-900">{{ lightReportedCount }} dari {{ lightComponentCount }}</dd></div>
        <div class="flex justify-between gap-4 px-3 py-2"><dt class="text-slate-700">Komponen berat</dt><dd class="font-semibold text-slate-900">{{ heavyReportedCount }} dari {{ heavyComponentCount }}</dd></div>
      </dl>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="rsm-start" class="field-label">Jam mulai</label>
          <input id="rsm-start" type="time" :value="startTime" required class="field" @input="emit('update:startTime', $event.target.value)" />
        </div>
        <div>
          <label for="rsm-end" class="field-label">Jam selesai</label>
          <input id="rsm-end" type="time" :value="endTime" required class="field" @input="emit('update:endTime', $event.target.value)" />
        </div>
        <p class="col-span-2 -mt-1 text-sm text-slate-700" aria-live="polite">
          Durasi: <span class="font-semibold text-slate-900">{{ duration > 0 ? duration + ' menit' : '-' }}</span>.
          Jika perangkat memakai AM/PM: 12:00 PM siang, 12:00 AM tengah malam.
        </p>
      </div>

      <div>
        <label for="rsm-notes" class="field-label">Catatan umum (opsional)</label>
        <textarea id="rsm-notes" :value="notes" rows="3" class="field resize-none" placeholder="Ringkasan pekerjaan atau kendala" @input="emit('update:notes', $event.target.value)"></textarea>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary px-4" @click="emit('close')">Batal</button>
      <button type="submit" class="btn btn-success px-4" :disabled="submitting">
        <Loader2 v-if="submitting" class="animate-spin" aria-hidden="true" />
        {{ submitting ? 'Mengirim...' : 'Kirim laporan' }}
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { Loader2 } from 'lucide-vue-next';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  machine: { type: Object, default: null },
  scheduleLabel: { type: String, default: '' },
  scheduleStatus: { type: String, default: '' },
  scheduleClass: { type: String, default: '' },
  lightReportedCount: { type: Number, default: 0 },
  lightComponentCount: { type: Number, default: 0 },
  heavyReportedCount: { type: Number, default: 0 },
  heavyComponentCount: { type: Number, default: 0 },
  startTime: { type: String, default: '' },
  endTime: { type: String, default: '' },
  duration: { type: Number, default: 0 },
  notes: { type: String, default: '' },
  submitting: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'update:startTime', 'update:endTime', 'update:notes']);

</script>
