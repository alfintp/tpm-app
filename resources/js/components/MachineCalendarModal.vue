<template>
  <!-- Detail satu hari -->
  <Teleport to="body">
    <ModalShell
      v-if="dayModal.show"
      :title="dayModal.label"
      :subtitle="dayModal.holidayName || (dayModal.isSunday ? 'Hari Minggu' : '')"
      size="sm"
      @close="dayModal.show = false"
    >
      <ul v-if="dayModal.machines.length > 0" class="space-y-1.5">
        <li v-for="machine in dayModal.machines" :key="machine.id + machine.status">
          <button
            type="button"
            class="flex min-h-12 w-full items-center justify-between gap-3 rounded-md border px-3 py-2 text-left"
            :class="getMachineBadgeClass(machine.status)"
            @click="navigateToMachine(machine.id)"
          >
            <span class="min-w-0">
              <span class="block truncate text-sm font-semibold">{{ machine.name }}</span>
              <span class="block text-xs">{{ machine.kota === 'sby' ? 'Surabaya' : machine.kota === 'pasuruan' ? 'Pasuruan' : machine.kota }}</span>
            </span>
            <span class="flex shrink-0 items-center gap-1 text-xs font-semibold">
              <component :is="statusIcon(machine.status)" class="size-4" aria-hidden="true" />
              {{ statusLabel(machine.status) }}
            </span>
          </button>
        </li>
      </ul>
      <p v-else class="py-6 text-center text-sm text-slate-700">Tidak ada jadwal pada hari ini.</p>
    </ModalShell>
  </Teleport>

  <ModalShell v-if="show" title="Kalender Maintenance" size="full" @close="$emit('close')">
    <!-- Bilah atas: bulan, ringkasan beban, kota, tampilkan semua (satu baris) -->
    <div class="mb-2 flex flex-wrap items-center gap-x-3 gap-y-2">
      <div class="flex items-center gap-1" role="group" aria-label="Pilih bulan">
        <button type="button" class="btn btn-secondary btn-icon" aria-label="Bulan sebelumnya" @click="previousMonth"><ChevronLeft aria-hidden="true" /></button>
        <h3 class="min-w-36 text-center text-base font-bold text-slate-900" aria-live="polite">{{ currentMonthYear }}</h3>
        <button type="button" class="btn btn-secondary btn-icon" aria-label="Bulan berikutnya" @click="nextMonth"><ChevronRight aria-hidden="true" /></button>
      </div>
      <p class="text-sm text-slate-800" role="status">{{ monthSummary }}</p>
      <div class="ml-auto flex items-center gap-3">
        <div v-if="hasBothCities">
          <label for="cal-kota" class="sr-only">Kota</label>
          <select id="cal-kota" v-model="filterKota" class="field w-40">
            <option value="">Semua kota</option>
            <option value="pasuruan">Pasuruan</option>
            <option value="sby">Surabaya</option>
          </select>
        </div>
        <button type="button" role="switch" :aria-checked="showAll" class="hidden min-h-10 items-center gap-2 select-none lg:flex" @click="showAll = !showAll">
          <span class="text-sm font-medium text-slate-900">Tampilkan semua mesin</span>
          <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors" :class="showAll ? 'bg-brand-brown' : 'bg-slate-500'" aria-hidden="true">
            <span class="inline-block size-4 rounded-full bg-white transition-transform" :class="showAll ? 'translate-x-[18px]' : 'translate-x-0.5'"></span>
          </span>
        </button>
      </div>
    </div>

    <!-- Keterangan -->
    <ul class="mb-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-800" aria-label="Keterangan status">
      <li v-for="s in legend" :key="s.key" class="flex items-center gap-1.5">
        <component :is="s.icon" class="size-4" :class="s.iconClass" aria-hidden="true" />{{ s.label }}
      </li>
      <li class="flex items-center gap-1.5"><span class="size-3 rounded-sm border border-rose-300 bg-rose-100" aria-hidden="true"></span>Libur / Minggu</li>
      <li v-if="holidayLoading" class="text-slate-700" role="status">Memuat hari libur...</li>
    </ul>

    <!-- HP dan tablet: kisi titik + daftar -->
    <div class="lg:hidden">
      <div class="mb-1 grid grid-cols-7 gap-1" aria-hidden="true">
        <div v-for="(day, idx) in dayNames" :key="day" :class="idx === 0 ? 'text-rose-800' : 'text-slate-700'" class="py-1 text-center text-xs font-semibold">{{ day }}</div>
      </div>
      <div class="grid grid-cols-7 gap-1">
        <button
          v-for="day in calendarDays" :key="day.date"
          type="button"
          :class="getCalendarDayClass(day)"
          class="min-h-14 rounded-md border p-1 text-left sm:min-h-16 sm:p-1.5"
          :aria-label="dayAriaLabel(day)"
          @click="openDayModal(day)"
        >
          <span class="block text-sm font-medium" :class="(day.isSunday || day.isHolidayDay) && day.isCurrentMonth ? 'font-bold text-rose-800' : ''">{{ day.dayNumber }}</span>
          <span v-if="day.machines.length > 0" class="mt-0.5 flex flex-wrap items-center gap-0.5">
            <span v-for="(machine, index) in day.machines.slice(0, 5)" :key="index" class="size-2.5 rounded-full" :class="getMachineDotClass(machine.status)"></span>
            <span v-if="day.machines.length > 5" class="text-xs font-bold leading-none text-slate-700">+{{ day.machines.length - 5 }}</span>
          </span>
        </button>
      </div>

      <h3 class="mb-2 mt-4 border-t border-slate-200 pt-3 text-sm font-semibold text-slate-900">Detail jadwal bulan ini</h3>
      <p v-if="calendarDaysWithMachines.length === 0" class="py-4 text-center text-sm text-slate-700">Tidak ada jadwal.</p>
      <ul class="space-y-2">
        <li v-for="day in calendarDaysWithMachines" :key="day.date" class="rounded-md border border-slate-200 bg-slate-50 p-2.5">
          <div class="mb-1.5 flex items-center justify-between">
            <span class="text-sm font-bold text-brand-brown">{{ day.dayNumber }} {{ currentMonthName }}</span>
            <span v-if="day.isToday" class="badge badge-slate">Hari ini</span>
          </div>
          <ul class="space-y-1">
            <li v-for="(machine, index) in day.machines" :key="index">
              <button type="button" class="flex min-h-10 w-full items-center gap-2 rounded-md border px-2.5 text-left text-sm font-semibold pointer-coarse:min-h-11" :class="getMachineBadgeClass(machine.status)" @click="navigateToMachine(machine.id)">
                <component :is="statusIcon(machine.status)" class="size-4 shrink-0" aria-hidden="true" />
                <span class="min-w-0 flex-1 truncate">{{ machine.name }}</span>
                <span class="shrink-0 text-xs font-medium">{{ statusLabel(machine.status) }}</span>
              </button>
            </li>
          </ul>
        </li>
      </ul>
    </div>

    <!-- Laptop: kisi bulan penuh -->
    <div class="hidden lg:block">
      <div class="grid grid-cols-7 gap-1">
        <div v-for="(day, idx) in dayNames" :key="day" :class="idx === 0 ? 'text-rose-800' : 'text-slate-700'" class="py-1.5 text-center text-sm font-semibold">{{ day }}</div>
        <div
          v-for="day in calendarDays" :key="day.date"
          :class="getCalendarDayClass(day)"
          class="min-h-24 rounded-md border p-1.5"
        >
          <div class="mb-0.5 flex items-center justify-between gap-1">
            <span class="text-sm font-medium" :class="(day.isSunday || day.isHolidayDay) && day.isCurrentMonth ? 'font-bold text-rose-800' : ''">{{ day.dayNumber }}</span>
            <span v-if="day.machines.length > 0 && day.isCurrentMonth" class="text-xs font-semibold text-slate-700" :aria-label="day.machines.length + ' mesin'">{{ day.machines.length }} mesin</span>
          </div>
          <div v-if="day.holidayName && day.isCurrentMonth" class="mb-1 line-clamp-1 text-xs font-medium text-rose-800">{{ day.holidayName }}</div>
          <div v-if="day.machines.length > 0" class="space-y-0.5">
            <button
              v-for="machine in visibleMachines(day)" :key="machine.id + machine.status"
              type="button"
              class="flex min-h-6 w-full items-center gap-1 rounded-sm border px-1.5 text-left text-xs font-semibold"
              :class="getMachineBadgeClass(machine.status)"
              :title="machine.name + ', ' + statusLabel(machine.status)"
              @click.stop="navigateToMachine(machine.id)"
            >
              <component :is="statusIcon(machine.status)" class="size-3.5 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ machine.name }}</span>
            </button>
            <button
              v-if="!showAll"
              type="button"
              class="w-full rounded-sm py-0.5 text-center text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-brand-brown"
              @click.stop="openDayModal(day)"
            >{{ day.machines.length > 3 ? `+${day.machines.length - 3} lagi` : 'Lihat semua' }}</button>
          </div>
        </div>
      </div>
    </div>
  </ModalShell>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import axios from 'axios';
import { useAuth } from '../composables/useAuth.js';
import { getMonthlyPeriods } from '../composables/useSchedulePeriods.js';
import ModalShell from './ModalShell.vue';
import { ChevronLeft, ChevronRight, CircleCheck, TriangleAlert, Clock } from 'lucide-vue-next';

const props = defineProps({
  show:     { type: Boolean, required: true },
  machines: { type: Array, default: () => [] },
});

defineEmits(['close']);

const { hasBothCities } = useAuth();
const filterKota = ref('');
const machines = ref([]); // Local machines state that persists across month changes

// Tampilan desktop: 3 mesin pertama per tanggal (rapi), atau semuanya saat toggle aktif.
const COLLAPSED_LIMIT = 3;
const showAll = ref(false);
const visibleMachines = (day) => (showAll.value ? day.machines : day.machines.slice(0, COLLAPSED_LIMIT));

const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const months   = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// ── Day detail modal ──────────────────────────────────────────────────────────
const dayModal = ref({ show: false, label: '', isSunday: false, holidayName: null, machines: [] });

const navigateToMachine = (machineId) => {
  dayModal.value.show = false;
  window.location.href = `/machine/${machineId}`;
};

const openDayModal = (day) => {
  const d = new Date(day.date);
  const label = `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
  dayModal.value = {
    show: true,
    label,
    isSunday: day.isSunday,
    holidayName: day.holidayName,
    machines: day.machines,
  };
};
// ──────────────────────────────────────────────────────────────────────────────

watch(() => props.show, (val) => {
  if (val) {
    // Initialize local machines from props (only once)
    if (machines.value.length === 0) {
      machines.value = JSON.parse(JSON.stringify(props.machines)); // Deep copy to avoid mutating props
    }
    filterKota.value = '';
    showAll.value = false; // selalu mulai dari tampilan ringkas (3 per tanggal)
    fetchHolidays(currentYear.value);
    // Load records for current month when modal opens
    loadRecordsForMonth(currentYear.value, currentMonth.value);
  }
});

const filteredMachines = computed(() => {
  if (hasBothCities.value && filterKota.value) {
    return machines.value.filter(m => m.kota === filterKota.value);
  }
  return machines.value;
});

// ── Holiday data ──────────────────────────────────────────────────────────────
// Stored as plain reactive object { 'YYYY-MM-DD': description } for Vue reactivity
const holidayMap   = ref({}); // { 'YYYY-MM-DD': 'Nama Hari Libur' }
const fetchedYears = ref({}); // { 'YYYY': true }, tracks which years are loaded
const holidayLoading = ref(false);

const fetchHolidays = async (year) => {
  if (fetchedYears.value[year]) return;
  holidayLoading.value = true;
  try {
    const res = await axios.get(`/api/holidays?year=${year}`);
    const list = res.data?.data ?? [];
    const additions = {};
    list.forEach(h => { additions[h.date] = h.description; });
    holidayMap.value   = { ...holidayMap.value, ...additions };
    fetchedYears.value = { ...fetchedYears.value, [year]: true };
  } catch (e) {
    console.warn('[MachineCalendar] Gagal mengambil data hari libur:', e.message);
    fetchedYears.value = { ...fetchedYears.value, [year]: true };
  } finally {
    holidayLoading.value = false;
  }
};

const isHoliday      = (dateStr) => !!holidayMap.value[dateStr];
const getHolidayName = (dateStr) => holidayMap.value[dateStr] ?? null;

// Use LOCAL date parts to avoid UTC→local timezone shift (e.g. WIB UTC+7)
const localDateStr = (d) => {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
};

const isOffDay = (date) => {
  const d = date instanceof Date ? date : new Date(date);
  if (d.getDay() === 0) return true;
  return isHoliday(localDateStr(d));
};

const advancePastOffDays = (date) => {
  const d = new Date(date);
  d.setHours(0, 0, 0, 0);
  let limit = 0;
  while (isOffDay(d) && limit++ < 7) d.setDate(d.getDate() + 1);
  return d;
};

const currentMonth = ref(new Date().getMonth());
const currentYear  = ref(new Date().getFullYear());
const toMonthKey = (year, month) => {
  const d = new Date(year, month, 1); // normalizes month overflow (-1 / 12)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
};
// The machines prop already carries the current month's records.
const loadedMonths = new Set([toMonthKey(new Date().getFullYear(), new Date().getMonth())]);
const inflightMonths = new Map();

watch(currentYear, (year) => fetchHolidays(year), { immediate: false });
onMounted(() => fetchHolidays(currentYear.value));

// Each month is fetched once, then served from memory.
const loadMonth = (year, month) => {
  const key = toMonthKey(year, month);
  if (loadedMonths.has(key)) return Promise.resolve();
  if (inflightMonths.has(key)) return inflightMonths.get(key);

  const request = axios.get('/api/machines/records', { params: { month: key } })
    .then(res => {
      const byMachine = res.data ?? {};
      machines.value.forEach(m => {
        const recs = byMachine[m.id];
        if (recs?.length) m.records = [...(m.records ?? []), ...recs];
      });
      loadedMonths.add(key);
    })
    .catch(e => console.warn('[MachineCalendar] Gagal load records bulan', key, e.message))
    .finally(() => inflightMonths.delete(key));

  inflightMonths.set(key, request);
  return request;
};

// Viewed month first, then its neighbours (the 42-cell grid spills into them).
const loadRecordsForMonth = async (year, month) => {
  await loadMonth(year, month);
  loadMonth(year, month - 1);
  loadMonth(year, month + 1);
};

watch([currentMonth, currentYear], ([month, year]) => {
  loadRecordsForMonth(year, month);
});

// ──────────────────────────────────────────────────────────────────────────────

const currentMonthYear = computed(() => `${months[currentMonth.value]} ${currentYear.value}`);
const currentMonthName = computed(() => months[currentMonth.value]);

const previousMonth = () => {
  if (currentMonth.value === 0) { currentMonth.value = 11; currentYear.value--; }
  else currentMonth.value--;
};
const nextMonth = () => {
  if (currentMonth.value === 11) { currentMonth.value = 0; currentYear.value++; }
  else currentMonth.value++;
};

// Build the canonical due-date projections covering the currently viewed month.
// Uses the same canonical monthly-period calculation as MachineDetail.vue
// (getMonthlyPeriods) instead of naively walking forward/backward by a fixed
// interval_days step, which drifts across months for 14/28-day schedules.
// Also pulls in the previous/next month's periods so the 42-cell calendar grid
// (which spills a few days into adjacent months) is fully covered.
const buildProjections = (schedules, viewYear, viewMonth) => {
  const dueDates = [];
  for (let offset = -1; offset <= 1; offset++) {
    const refDate = new Date(viewYear, viewMonth + offset, 15);
    getMonthlyPeriods(schedules, refDate).forEach(p => dueDates.push(p.due));
  }
  // Dedupe by timestamp
  const seen = new Set();
  const uniqueDues = dueDates.filter(d => {
    const t = d.getTime();
    if (seen.has(t)) return false;
    seen.add(t);
    return true;
  });

  return uniqueDues.map(due => {
    const shifted = advancePastOffDays(new Date(due));
    return { originalTime: due.getTime(), shiftedTime: shifted.getTime(), shiftedDate: shifted };
  });
};

const getMachinesForDate = (date, viewYear, viewMonth) => {
  const targetDate = new Date(date); targetDate.setHours(0, 0, 0, 0);
  const targetTime = targetDate.getTime();
  const today = new Date(); today.setHours(0, 0, 0, 0);
  const todayTime = today.getTime();
  const result = [];

  filteredMachines.value.forEach(machine => {
    const projections = buildProjections(machine.schedules ?? [], viewYear, viewMonth);

    // Check if this date is a scheduled date (shifted working-day)
    const shiftedMatch = projections.find(p => p.shiftedTime === targetTime);
    if (!shiftedMatch) return;

    // Find records for this date
    const dayRecords = (machine.records ?? []).filter(record => {
      const recDate = new Date(record.maintenance_date); recDate.setHours(0, 0, 0, 0);
      return recDate.getTime() === targetTime;
    });

    const totalComponents = machine.components_count ?? (machine.components ?? []).length;

    if (dayRecords.length > 0 && totalComponents > 0) {
      // Count unique checked components from records on this date
      const checkedIds = new Set();
      dayRecords.forEach(record => {
        (record.actions ?? []).forEach(a => {
          if (a.machine_component_id) checkedIds.add(a.machine_component_id);
        });
      });
      const checkedCount = checkedIds.size;

      if (checkedCount >= totalComponents) {
        result.push({ id: machine.id, name: machine.name, kota: machine.kota, status: 'completed' });
      } else {
        result.push({ id: machine.id, name: machine.name, kota: machine.kota, status: targetTime < todayTime ? 'overdue' : 'pending' });
      }
    } else {
      // No records for this date
      result.push({
        id: machine.id, name: machine.name, kota: machine.kota,
        status: targetTime < todayTime ? 'overdue' : 'pending',
      });
    }
  });
  return result.sort((a, b) => a.name.localeCompare(b.name));
};

const calendarDays = computed(() => {
  const firstDay = new Date(currentYear.value, currentMonth.value, 1);
  firstDay.setHours(0, 0, 0, 0);
  const lastDay = new Date(currentYear.value, currentMonth.value + 1, 0);
  lastDay.setHours(0, 0, 0, 0);
  const startDate = new Date(firstDay);
  startDate.setDate(startDate.getDate() - firstDay.getDay());
  const today = new Date(); today.setHours(0,0,0,0);
  return Array.from({ length: 42 }, (_, i) => {
    const date = new Date(startDate);
    date.setDate(startDate.getDate() + i);
    const dateStr = localDateStr(date);
    return {
      date: dateStr,
      dayNumber: date.getDate(),
      isCurrentMonth: date.getMonth() === currentMonth.value,
      isToday: date.getTime() === today.getTime(),
      isSunday: date.getDay() === 0,
      isHolidayDay: isHoliday(dateStr),
      holidayName: getHolidayName(dateStr),
      machines: getMachinesForDate(date, currentYear.value, currentMonth.value),
    };
  });
});

// Ringkasan beban bulan yang sedang dilihat: dipakai untuk menilai pemerataan jadwal.
const monthSummary = computed(() => {
  const workDays = calendarDays.value.filter(d => d.isCurrentMonth && !d.isSunday && !d.isHolidayDay);
  const counts = workDays.map(d => d.machines.length);
  const total = counts.reduce((a, b) => a + b, 0);
  if (total === 0) return 'Tidak ada jadwal bulan ini';
  return `${total} jadwal, ${Math.min(...counts)} sampai ${Math.max(...counts)} per hari kerja`;
});

const calendarDaysWithMachines = computed(() =>
  calendarDays.value.filter(d => d.machines.length > 0).slice(0, 7)
);

const getCalendarDayClass = (day) => {
  if (!day.isCurrentMonth) return 'border-slate-200 bg-slate-100 text-slate-600';
  if (day.isToday) return 'border-brand-gradation bg-brand-cream ring-2 ring-brand-gradation';
  if (day.isSunday || day.isHolidayDay) return 'border-rose-200 bg-rose-50';
  return 'border-slate-200 bg-white';
};

// Status ditandai teks dan ikon, bukan hanya warna.
const statusLabel = (status) => ({ completed: 'Selesai', overdue: 'Terlambat', pending: 'Belum dicek' }[status] ?? '');
const statusIcon = (status) => ({ completed: CircleCheck, overdue: TriangleAlert, pending: Clock }[status] ?? Clock);

const legend = [
  { key: 'completed', label: 'Selesai', icon: CircleCheck, iconClass: 'text-emerald-700' },
  { key: 'pending', label: 'Belum dicek', icon: Clock, iconClass: 'text-blue-700' },
  { key: 'overdue', label: 'Terlambat', icon: TriangleAlert, iconClass: 'text-red-700' },
];

const dayAriaLabel = (day) => {
  const base = day.dayNumber + ' ' + (day.isCurrentMonth ? currentMonthName.value : '');
  return day.machines.length ? base + ', ' + day.machines.length + ' mesin terjadwal' : base + ', tidak ada jadwal';
};

const getMachineBadgeClass = (status) => ({
  completed: 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100',
  overdue:   'border-red-200 bg-red-50 text-red-800 hover:bg-red-100',
  pending:   'border-blue-200 bg-blue-50 text-blue-800 hover:bg-blue-100',
}[status] ?? 'border-slate-200 bg-slate-50 text-slate-800');

const getMachineDotClass = (status) => ({
  completed: 'bg-emerald-700',
  overdue:   'bg-red-700',
  pending:   'bg-blue-700',
}[status] ?? 'bg-slate-600');
</script>
