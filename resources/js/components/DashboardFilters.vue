<template>
  <div class="grid gap-3 sm:grid-cols-[repeat(auto-fit,minmax(12rem,1fr))]">
    <div>
      <label :for="`${idPrefix}-search`" class="field-label">Cari mesin</label>
      <SearchInput
        :input-id="`${idPrefix}-search`"
        :model-value="search"
        @update:model-value="$emit('update:search', $event)"
        placeholder="Nama mesin atau lokasi"
        wrapper-class="max-w-none"
      />
    </div>

    <div v-if="hasBothCities">
      <label :for="`${idPrefix}-city`" class="field-label">Kota</label>
      <select :id="`${idPrefix}-city`" :value="city" @change="$emit('update:city', $event.target.value)" class="field">
        <option value="">Semua kota</option>
        <option value="pasuruan">Pasuruan</option>
        <option value="sby">Surabaya</option>
      </select>
    </div>

    <div class="relative">
      <label :for="`${idPrefix}-location`" class="field-label">Lokasi / area</label>
      <input
        :id="`${idPrefix}-location`"
        :value="location"
        @input="$emit('update:location', $event.target.value); showLocationDropdown = true"
        @focus="showLocationDropdown = true"
        @blur="showLocationDropdown = false"
        @keydown.esc="showLocationDropdown = false"
        type="text"
        role="combobox"
        autocomplete="off"
        aria-autocomplete="list"
        :aria-expanded="showLocationDropdown && filteredLocations.length > 0"
        :aria-controls="`${idPrefix}-location-list`"
        placeholder="Semua lokasi"
        class="field pr-11"
      />
      <button
        v-if="location || selectedLocation"
        @click="$emit('clear-location')"
        type="button"
        class="btn btn-ghost absolute bottom-0 right-0 size-10 min-h-0 px-0 pointer-coarse:size-11"
        aria-label="Hapus filter lokasi"
      >
        <X />
      </button>
      <ul
        v-if="showLocationDropdown && filteredLocations.length > 0"
        :id="`${idPrefix}-location-list`"
        role="listbox"
        class="absolute left-0 right-0 top-full z-50 mt-1 max-h-60 overflow-y-auto rounded-lg border border-slate-300 bg-white py-1 shadow-lg"
      >
        <li v-for="loc in filteredLocations" :key="loc" role="presentation">
          <button
            type="button"
            role="option"
            :aria-selected="loc === selectedLocation"
            @mousedown.prevent
            @click="$emit('select-location', loc); showLocationDropdown = false"
            class="flex min-h-10 w-full items-center px-3 text-left text-sm text-slate-800 hover:bg-slate-100 pointer-coarse:min-h-11"
            :class="loc === selectedLocation ? 'bg-brand-cream font-semibold' : ''"
          >
            {{ loc }}
          </button>
        </li>
      </ul>
    </div>

    <div v-if="showSort">
      <label :for="`${idPrefix}-sort`" class="field-label">Urutkan</label>
      <select :id="`${idPrefix}-sort`" :value="sort" @change="$emit('update:sort', $event.target.value)" class="field">
        <option value="name">Nama A-Z</option>
        <option value="condition_asc">Kondisi terendah</option>
        <option value="condition_desc">Kondisi tertinggi</option>
      </select>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { X } from 'lucide-vue-next';
import SearchInput from './SearchInput.vue';

const props = defineProps({
  search: { type: String, default: '' },
  city: { type: String, default: '' },
  location: { type: String, default: '' },
  selectedLocation: { type: String, default: '' },
  locations: { type: Array, default: () => [] },
  sort: { type: String, default: 'name' },
  showSort: { type: Boolean, default: false },
  hasBothCities: { type: Boolean, default: false },
  idPrefix: { type: String, default: 'dash' },
});

defineEmits(['update:search', 'update:city', 'update:location', 'update:sort', 'select-location', 'clear-location']);

const showLocationDropdown = ref(false);

const filteredLocations = computed(() => {
  if (!props.location) return props.locations;
  const q = props.location.toLowerCase();
  return props.locations.filter(loc => loc.toLowerCase().includes(q));
});
</script>
