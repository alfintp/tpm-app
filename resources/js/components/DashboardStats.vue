<template>
  <section aria-label="Ringkasan kondisi mesin" class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-2">
    <StatCard :value="activeMachines" label="Mesin aktif" color="brand">
      <template #icon><Power class="size-5" aria-hidden="true" /></template>
    </StatCard>
    <StatCard :value="healthyMachines" label="Kondisi di atas 80%" color="green">
      <template #icon><CircleCheck class="size-5" aria-hidden="true" /></template>
    </StatCard>
    <StatCard :value="criticalMachines" label="Kondisi di bawah 50%" color="red">
      <template #icon><TriangleAlert class="size-5" aria-hidden="true" /></template>
    </StatCard>
    <StatCard :value="props.machines.length" label="Mesin terdaftar" color="blue">
      <template #icon><Cog class="size-5" aria-hidden="true" /></template>
    </StatCard>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { Power, CircleCheck, TriangleAlert, Cog } from 'lucide-vue-next';
import StatCard from './StatCard.vue';

const props = defineProps({
  machines: { type: Array, default: () => [] },
});

const activeMachines = computed(() => props.machines.filter(m => m.status === 'active').length);
const healthyMachines = computed(() => props.machines.filter(m => m.condition_pct > 80).length);
const criticalMachines = computed(() => props.machines.filter(m => m.condition_pct < 50).length);
</script>
