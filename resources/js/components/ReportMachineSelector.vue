<template>
  <section class="panel p-3" aria-labelledby="rms-label">
    <div v-if="loading" class="flex items-center gap-2 text-sm text-slate-700" role="status">
      <Spinner class="size-4 text-brand-brown" />
      Memuat daftar mesin...
    </div>
    <div v-else>
      <label id="rms-label" for="rms-input" class="field-label mb-1">Pilih mesin</label>
      <div class="relative" v-click-outside="closeCombobox">
        <input
          id="rms-input"
          ref="inputRef"
          :value="search"
          role="combobox"
          aria-autocomplete="list"
          aria-controls="rms-list"
          :aria-expanded="open && filteredGroups.length > 0"
          placeholder="Ketik nama mesin"
          class="field pr-16"
          autocomplete="off"
          @input="$emit('update:search', $event.target.value); open = true"
          @focus="open = true"
          @keydown.escape="open = false"
          @keydown.enter.prevent="selectFirst"
        />
        <button
          v-if="search || selected"
          type="button"
          aria-label="Hapus pilihan mesin"
          class="absolute right-8 top-1/2 z-10 flex size-7 -translate-y-1/2 items-center justify-center rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 pointer-coarse:size-9"
          @click="clear"
        >
          <X class="size-4" aria-hidden="true" />
        </button>
        <ChevronDown class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-600" aria-hidden="true" />

        <div
          v-if="open && filteredGroups.length > 0"
          id="rms-list"
          role="listbox"
          class="absolute z-30 mt-1 max-h-72 w-full overflow-y-auto rounded-md border border-slate-300 bg-white shadow-lg"
        >
          <p class="flex items-center gap-2 border-b border-slate-200 bg-white px-3 py-2 text-xs text-slate-800" role="presentation">
            <span class="size-3 shrink-0 rounded-sm border border-orange-500 bg-orange-50" aria-hidden="true"></span>
            Latar jingga: bisa dicek sekarang (H-{{ daysBefore }} sampai H+{{ daysAfter }} dari jadwal)
          </p>
          <template v-for="group in filteredGroups" :key="group.city">
            <div class="border-b border-slate-200 bg-white px-3 pb-1 pt-2 text-xs font-semibold text-slate-700" role="presentation">{{ cityLabel(group.city) }}</div>
            <button
              v-for="m in group.machines" :key="m.id"
              type="button"
              role="option"
              :aria-selected="selected === m.id"
              class="menu-item gap-3 py-2 hover:bg-brand-cream focus-visible:bg-brand-cream"
              :class="selected === m.id ? 'bg-brand-cream' : scheduleStatus(m).rowClass"
              @mousedown.prevent="select(m)"
            >
              <span class="min-w-0 flex-1 truncate" :class="selected === m.id ? 'font-bold text-brand-brown' : ''">
                <span v-if="scheduleStatus(m).canCheck" class="sr-only">Bisa dicek sekarang: </span>{{ m.name }}
              </span>
              <span v-if="scheduleStatus(m).label" class="badge shrink-0" :class="scheduleStatus(m).badgeClass">{{ scheduleStatus(m).label }}</span>
              <span class="badge badge-slate shrink-0">{{ m.kota === 'sby' ? 'SBY' : m.kota === 'pasuruan' ? 'PSN' : m.kota }}</span>
            </button>
          </template>
        </div>
        <div
          v-else-if="open && search.length > 0 && filteredMachines.length === 0"
          class="absolute z-30 mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 shadow-lg"
        >Tidak ada mesin dengan nama tersebut.</div>
      </div>

      <p v-if="machine" class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-700">
        <span class="badge badge-slate font-mono">{{ machine.kode }}</span>
        <span v-if="machine.kota" class="badge border-brand-cream bg-brand-cream text-brand-brown">{{ machine.kota === 'sby' ? 'Surabaya' : 'Pasuruan' }}</span>
        <span v-if="machine.location">{{ machine.location }}</span>
        <span class="font-semibold text-slate-900">{{ machine.components_count ?? machine.components?.length ?? 0 }} komponen</span>
      </p>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import { getCurrentPeriod } from '../composables/useSchedulePeriods.js';
import Spinner from '../../views/components/ui/spinner/Spinner.vue';
import { X, ChevronDown } from 'lucide-vue-next';

const props = defineProps({
  loading: { type: Boolean, default: false },
  machines: { type: Array, default: () => [] },
  search: { type: String, default: '' },
  selected: { type: [String, Number], default: '' },
  machine: { type: Object, default: null },
  daysBefore: { type: Number, default: 2 },
  daysAfter: { type: Number, default: 0 },
});

const emit = defineEmits(['update:search', 'select', 'clear']);

const open = ref(false);
const inputRef = ref(null);

const vClickOutside = {
  mounted(el, binding) {
    el._clickOutside = (e) => { if (!el.contains(e.target)) binding.value(); };
    document.addEventListener('mousedown', el._clickOutside);
  },
  unmounted(el) { document.removeEventListener('mousedown', el._clickOutside); }
};

const filteredMachines = computed(() => {
  const q = props.search.trim().toLowerCase();
  const list = q ? props.machines.filter(m => m.name.toLowerCase().includes(q)) : props.machines;
  // Sort by urgency: terlambat (0) > belum dicek (1) > hari ini (2) > besok (3) > ... > sudah dicek (5)
  return [...list].sort((a, b) => scheduleStatus(a).priority - scheduleStatus(b).priority);
});

const filteredGroups = computed(() => {
  const groups = {};
  for (const m of filteredMachines.value) {
    const city = m.kota || 'lainnya';
    if (!groups[city]) groups[city] = [];
    groups[city].push(m);
  }
  return Object.entries(groups).map(([city, machines]) => ({ city, machines }));
});

const cityLabel = (city) => {
  const map = { sby: 'Surabaya', pasuruan: 'Pasuruan', lainnya: 'Lainnya' };
  return map[city] ?? city;
};

// Mesin bisa dicek bila ada jadwal aktif yang hari ini jatuh di antara H-sebelum dan H+sesudah
// (diatur admin di pengaturan jendela maintenance).
const OPEN_ROW = 'bg-orange-50';
const isWindowOpen = (m) => {
  const today = new Date(); today.setHours(0, 0, 0, 0);
  return (m.schedules ?? []).filter(sc => sc.is_active !== false).some(sc =>
    (sc.occurrences ?? []).some(o => {
      const due = new Date(o.due_date); due.setHours(0, 0, 0, 0);
      const diff = Math.round((due - today) / 86400000);
      return diff >= -props.daysAfter && diff <= props.daysBefore;
    })
  );
};

const scheduleStatus = (m) => {
  const today = new Date(); today.setHours(0,0,0,0);
  const monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
  const monthEnd = new Date(today.getFullYear(), today.getMonth() + 1, 0);

  const records = m.records ?? [];
  const totalComponents = m.components_count ?? (m.components ?? []).length;
  const completedThisMonth = records.filter(r => {
    if (!r.maintenance_date) return false;
    const d = new Date(r.maintenance_date);
    return d >= monthStart && d <= monthEnd && r.status === 'completed';
  });
  const allCheckedThisMonth = completedThisMonth.some(r => {
    const checked = new Set((r.actions ?? []).map(a => a.machine_component_id).filter(Boolean)).size;
    return totalComponents > 0 && checked >= totalComponents;
  });
  if (allCheckedThisMonth) return { label: 'Sudah dicek', badgeClass: 'badge-green', rowClass: '', priority: 5 };
  const partialThisMonth = completedThisMonth.some(r => {
    const checked = new Set((r.actions ?? []).map(a => a.machine_component_id).filter(Boolean)).size;
    return totalComponents > 0 && checked > 0 && checked < totalComponents;
  });
  if (partialThisMonth) { const open = isWindowOpen(m); return { label: 'Belum dicek', badgeClass: 'badge-red', rowClass: open ? OPEN_ROW : '', canCheck: open, priority: open ? 0 : 1 }; }

  const period = getCurrentPeriod(m.schedules ?? []);
  if (!period) return { label: null, badgeClass: '', rowClass: '', priority: 9 };

  const diffDays = period.diffDays;
  const canCheck = isWindowOpen(m);
  const rowClass = canCheck ? OPEN_ROW : '';

  if (diffDays < 0) return { label: `Terlambat ${Math.abs(diffDays)}h`, badgeClass: 'badge-red', rowClass, canCheck, priority: canCheck ? 0 : 7 };
  if (diffDays === 0) return { label: 'Hari ini', badgeClass: 'badge-green', rowClass, canCheck, priority: canCheck ? 0 : 2 };
  if (diffDays === 1) return { label: 'Besok', badgeClass: 'badge-amber', rowClass, canCheck, priority: canCheck ? 0 : 3 };
  if (diffDays <= 7) return { label: `${diffDays} hari lagi`, badgeClass: 'badge-blue', rowClass, canCheck, priority: canCheck ? 0 : 4 };
  return { label: `${diffDays}h lagi`, badgeClass: 'badge-slate', rowClass, canCheck, priority: canCheck ? 0 : 6 };
};

const closeCombobox = () => { open.value = false; };

const select = (m) => {
  open.value = false;
  emit('select', m);
};

const selectFirst = () => {
  if (filteredMachines.value.length > 0) select(filteredMachines.value[0]);
};

const clear = () => {
  emit('update:search', '');
  emit('clear');
  open.value = true;
  inputRef.value?.focus();
};
</script>
