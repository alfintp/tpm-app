<template>
  <div>
    <label :for="id" class="field-label">
      {{ label }}
      <template v-if="required"><span class="text-red-700" aria-hidden="true"> *</span><span class="sr-only"> (wajib)</span></template>
    </label>
    <slot :id="id" :describedby="describedby" :invalid="!!error" />
    <p v-if="hint && !error" :id="`${id}-hint`" class="field-hint">{{ hint }}</p>
    <p v-if="error" :id="`${id}-error`" class="mt-1 text-sm font-medium text-red-700" role="alert">{{ error }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue';

// Satu bentuk untuk semua isian formulir: label terhubung ke input, tanda wajib, petunjuk, dan pesan error di bawah field.
// Pakai: <FormField id="x" label="Nama" required :error="errors.name" v-slot="f">
//          <input :id="f.id" :aria-describedby="f.describedby" :aria-invalid="f.invalid" class="field" ...>
//        </FormField>
// Field yang error diberi class "border-red-700" oleh pemakai (lihat f.invalid).
const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  required: { type: Boolean, default: false },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
});

const describedby = computed(() => props.error ? `${props.id}-error` : (props.hint ? `${props.id}-hint` : undefined));
</script>
