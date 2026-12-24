<template>
  <main class="flex min-h-svh flex-col items-center justify-center bg-brand-cream px-4 py-8">
    <div class="mb-5 flex flex-col items-center gap-2">
      <img :src="'/images/logo-lsi-full.png'" alt="Ladang Sehat Indonesia" width="560" height="356" class="h-auto w-40 sm:w-48">
      <h1 class="text-2xl font-bold text-brand-brown">TPM System</h1>
    </div>

    <form class="panel w-full max-w-sm space-y-4 p-5" novalidate @submit.prevent="handleLogin">
      <h2 class="text-lg font-semibold text-slate-900">Masuk</h2>

      <p v-if="error" class="flex items-start gap-2 rounded-md border border-red-300 bg-red-50 px-3 py-2 text-sm font-medium text-red-800" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span>{{ error }}</span>
      </p>

      <div>
        <label for="email" class="field-label">Email</label>
        <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" inputmode="email" required placeholder="nama@ladanglima.com" />
      </div>

      <div>
        <label for="password" class="field-label">Kata sandi</label>
        <div class="relative">
          <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" class="field pr-12" autocomplete="current-password" required />
          <button
            type="button"
            class="btn btn-ghost btn-icon-sm absolute right-1 top-1/2 -translate-y-1/2"
            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            :aria-pressed="showPassword"
            @click="showPassword = !showPassword"
          >
            <EyeOff v-if="showPassword" aria-hidden="true" />
            <Eye v-else aria-hidden="true" />
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-full" :disabled="loading">
        <Loader2 v-if="loading" class="animate-spin" aria-hidden="true" />
        {{ loading ? 'Memproses...' : 'Masuk' }}
      </button>
    </form>

    <p class="mt-5 text-sm text-slate-700">&copy; {{ new Date().getFullYear() }} Ladang Lima</p>
  </main>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { Eye, EyeOff, Loader2, CircleAlert } from 'lucide-vue-next';
import { useAuth } from '../composables/useAuth.js';

const { login, isAuthenticated } = useAuth();

const form = reactive({ email: '', password: '' });
const loading = ref(false);
const error = ref(null);
const showPassword = ref(false);

onMounted(() => {
  if (isAuthenticated.value) {
    router.visit('/', { replace: true });
  }
});

async function handleLogin() {
  if (loading.value) return;
  if (!form.email.trim() || !form.password) {
    error.value = 'Email dan kata sandi wajib diisi.';
    return;
  }
  loading.value = true;
  error.value = null;

  const result = await login(form.email, form.password);

  loading.value = false;
  if (result.success) {
    router.visit('/', { replace: true });
  } else {
    error.value = result.message;
  }
}
</script>
