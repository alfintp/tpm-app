<template>
  <ol class="flex flex-wrap items-center gap-x-1 gap-y-0.5 whitespace-nowrap text-sm @3xl:flex-nowrap" :aria-label="summary">
    <li v-for="(step, i) in flowSteps" :key="step.step_order" class="flex items-center gap-1" :aria-current="isStepCurrent(step.step_order) ? 'step' : undefined">
      <span v-if="i > 0" class="text-slate-500" aria-hidden="true">&rsaquo;</span>
      <span class="inline-flex items-center gap-1" :class="stepClass(step.step_order)">
        <RotateCcw v-if="isStepRejected(step.step_order) && status === 'revision'" class="size-4 shrink-0" aria-hidden="true" />
        <X v-else-if="isStepRejected(step.step_order)" class="size-4 shrink-0" aria-hidden="true" />
        <Check v-else-if="isStepCompleted(step.step_order)" class="size-4 shrink-0" aria-hidden="true" />
        <Clock v-else-if="isStepCurrent(step.step_order)" class="size-4 shrink-0" aria-hidden="true" />
        <span v-else class="flex size-5 shrink-0 items-center justify-center rounded-full border border-slate-500 text-xs font-semibold leading-none" aria-hidden="true">{{ step.step_order }}</span>
        {{ step.role_display || step.role }}
        <span class="sr-only">({{ stepStateText(step.step_order) }})</span>
      </span>
    </li>
    <li v-if="!flowSteps.length" class="text-slate-700">Alur belum diatur</li>
  </ol>
</template>

<script setup>
import { computed } from 'vue';
import { Check, X, Clock, RotateCcw } from 'lucide-vue-next';

// Satu baris ringkas: tiap tahap = ikon + nama role. Status tahap selalu ada sebagai ikon dan teks sr-only.
const props = defineProps({
  flowSteps: { type: Array, required: true },
  currentStep: { type: Number, default: 1 },
  completedSteps: { type: Number, default: 0 },
  totalSteps: { type: Number, default: 0 },
  status: { type: String, default: 'pending' },
  pendingRole: { type: String, default: null },
  pendingRoleDisplay: { type: String, default: null },
});

const isRevisionStatus = computed(() => ['revision', 'revision_expired', 'rejected'].includes(props.status));
const isStepRejected = (step) => isRevisionStatus.value && step === props.currentStep;
const isStepCompleted = (step) => !isStepRejected(step) && step <= props.completedSteps;
const isStepCurrent = (step) => step === props.currentStep && props.status === 'pending';

const stepStateText = (step) => {
  if (isStepRejected(step)) return props.status === 'revision' ? 'minta revisi' : props.status === 'revision_expired' ? 'revisi terlewat' : 'ditolak';
  if (isStepCompleted(step)) return 'selesai';
  if (isStepCurrent(step)) return 'menunggu';
  return 'belum';
};

const stepClass = (step) => {
  if (isStepRejected(step)) return props.status === 'revision' ? 'font-semibold text-blue-800' : 'font-semibold text-red-800';
  if (isStepCompleted(step)) return 'text-emerald-800';
  if (isStepCurrent(step)) return 'font-semibold text-amber-800';
  return 'text-slate-700';
};

const summary = computed(() => `Tahap approval, selesai ${props.completedSteps} dari ${props.totalSteps}`);
</script>
