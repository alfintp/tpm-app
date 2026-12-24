<template>
  <main class="flex min-h-svh items-center justify-center bg-brand-cream p-4">
    <div class="panel w-full max-w-sm p-5 text-center">
      <h1 class="text-xl font-bold text-slate-900">Halaman tidak ditemukan</h1>
      <p class="mt-1 text-sm text-slate-700">Alamat yang Anda buka tidak ada atau sudah dipindahkan.</p>
      <button type="button" class="btn btn-primary mt-4 w-full" @click="goHome">Kembali ke Dashboard</button>
    </div>
  </main>
</template>

<script setup>
import { router } from '@inertiajs/vue3';

const goHome = () => router.visit('/');
</script>
