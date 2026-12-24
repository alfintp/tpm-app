<template>
  <div
    :class="[
      'flex items-start gap-3 rounded-lg border p-4',
      colorMap[color]?.bg ?? 'bg-slate-50',
      colorMap[color]?.border ?? 'border-slate-200',
    ]"
  >
    <!-- Icon slot (optional) -->
    <div
      v-if="$slots.icon"
      :class="[
        'flex size-10 shrink-0 items-center justify-center rounded-md',
        colorMap[color]?.iconBg ?? 'bg-slate-200',
      ]"
    >
      <slot name="icon" />
    </div>

    <div class="min-w-0 flex-1">
      <p :class="['text-2xl font-bold leading-none', colorMap[color]?.value ?? 'text-slate-800']">
        {{ value }}
      </p>
      <p class="mt-1.5 text-sm font-medium leading-snug text-slate-700">{{ label }}</p>
      <p v-if="sub" class="mt-0.5 text-xs text-slate-600">{{ sub }}</p>
    </div>
  </div>
</template>

<script setup>
defineProps({
  value: { type: [String, Number], required: true },
  label: { type: String, required: true },
  sub: { type: String, default: '' },
  color: {
    type: String,
    default: 'slate',
    validator: (v) => ['amber', 'green', 'red', 'blue', 'indigo', 'purple', 'teal', 'slate', 'brand'].includes(v),
  },
});

// Teks angka memakai tingkat 700+ agar lolos kontras 4.5:1 di atas latar tintnya.
const colorMap = {
  amber:  { bg: 'bg-amber-50',  border: 'border-amber-200',  value: 'text-amber-800',  iconBg: 'bg-amber-100 text-amber-800' },
  green:  { bg: 'bg-green-50',  border: 'border-green-200',  value: 'text-green-800',  iconBg: 'bg-green-100 text-green-800' },
  red:    { bg: 'bg-red-50',    border: 'border-red-200',    value: 'text-red-800',    iconBg: 'bg-red-100 text-red-800' },
  blue:   { bg: 'bg-blue-50',   border: 'border-blue-200',   value: 'text-blue-800',   iconBg: 'bg-blue-100 text-blue-800' },
  indigo: { bg: 'bg-blue-50', border: 'border-blue-200', value: 'text-blue-800', iconBg: 'bg-blue-100 text-blue-800' },
  purple: { bg: 'bg-purple-50', border: 'border-purple-200', value: 'text-purple-800', iconBg: 'bg-purple-100 text-purple-800' },
  teal:   { bg: 'bg-teal-50',   border: 'border-teal-200',   value: 'text-teal-800',   iconBg: 'bg-teal-100 text-teal-800' },
  slate:  { bg: 'bg-slate-50',  border: 'border-slate-200',  value: 'text-slate-800',  iconBg: 'bg-slate-200 text-slate-700' },
  brand:  { bg: 'bg-brand-cream', border: 'border-brand-brown/20', value: 'text-brand-brown', iconBg: 'bg-brand-brown/10 text-brand-brown' },
};
</script>
