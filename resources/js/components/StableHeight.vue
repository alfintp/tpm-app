<template>
  <div :style="reserved ? { minHeight: `${reserved}px` } : undefined">
    <div ref="inner"><slot /></div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';

// Menjaga tinggi daftar tetap setinggi halaman terbesar yang pernah tampil, supaya bar pagination
// di bawahnya tidak naik turun saat pindah halaman (halaman terakhir lebih pendek, baris berbeda tinggi).
// Tinggi dihitung ulang saat `resetKey` berubah (filter, jumlah data, baris per halaman)
// dan saat lebar area berubah (tata letak ikut berubah).
const props = defineProps({
  resetKey: { type: [String, Number], default: '' },
});

const inner = ref(null);
const reserved = ref(0);
let observer = null;
let lastWidth = 0;

onMounted(() => {
  observer = new ResizeObserver(([entry]) => {
    const height = Math.ceil(entry.contentRect.height);
    const width = Math.round(entry.contentRect.width);
    if (width !== lastWidth) {
      lastWidth = width;
      reserved.value = height;
    } else if (height > reserved.value) {
      reserved.value = height;
    }
  });
  observer.observe(inner.value);
});

onBeforeUnmount(() => observer?.disconnect());

watch(() => props.resetKey, () => {
  reserved.value = inner.value ? Math.ceil(inner.value.getBoundingClientRect().height) : 0;
});
</script>
