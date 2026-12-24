<template>
  <div class="space-y-4">
    <PageHeader title="Manajemen Notifikasi">
      <template #actions>
        <button type="button" @click="openCreate" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Buat Notifikasi
        </button>
      </template>
    </PageHeader>

    <!-- Ringkasan -->
    <div class="grid grid-cols-3 gap-3">
      <StatCard :value="notifications.length" label="Total Notifikasi" color="brand" />
      <StatCard :value="activeCount" label="Aktif" color="green" />
      <StatCard :value="notifications.length - activeCount" label="Nonaktif" color="slate" />
    </div>

    <!-- Daftar -->
    <section class="panel overflow-hidden" aria-labelledby="notif-list-title">
      <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-100 px-4 py-3">
        <h2 id="notif-list-title" class="text-base font-semibold text-slate-900">Daftar Notifikasi</h2>
        <span class="text-sm text-slate-700">{{ notifications.length }} item</span>
      </div>

      <div v-if="loading" class="flex flex-col items-center justify-center gap-2 px-4 py-14" role="status" aria-live="polite">
        <svg class="size-8 animate-spin text-brand-brown" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
        <p class="text-base font-semibold text-slate-800">Memuat notifikasi...</p>
      </div>

      <div v-else-if="notifications.length === 0" class="px-4 py-14 text-center">
        <svg class="mx-auto mb-3 size-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <p class="text-base font-semibold text-slate-800">Belum ada notifikasi</p>
        <p class="mt-1 text-sm text-slate-600">Klik "Buat Notifikasi" untuk menambahkan info fitur atau pembaruan.</p>
      </div>

      <ul v-else class="divide-y divide-slate-200">
        <li
          v-for="n in notifications"
          :key="n.id"
          class="flex flex-col gap-3 px-4 py-4 transition-colors hover:bg-slate-50 sm:flex-row sm:items-start sm:justify-between"
        >
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-base font-semibold text-slate-900">{{ n.title }}</h3>
              <span :class="n.is_active ? 'badge-green' : 'badge-slate'" class="badge">{{ n.is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-700">{{ n.body }}</p>
            <p class="mt-1.5 text-xs text-slate-600">{{ formatDate(n.created_at) }}</p>
          </div>

          <div class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end">
            <RowAction :label="n.is_active ? 'Nonaktifkan' : 'Aktifkan'" @click="toggleActive(n)">
              <svg v-if="n.is_active" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
              <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </RowAction>
            <RowAction label="Edit" @click="openEdit(n)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </RowAction>
            <RowAction label="Hapus" tone="danger" @click="confirmDelete(n)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-6a1 1 0 00-1 1v3M4 7h16"/></svg>
            </RowAction>
          </div>
        </li>
      </ul>
    </section>

    <!-- Modal Buat / Edit -->
    <ModalShell
      v-if="showModal"
      as-form
      :title="editingId ? 'Edit Notifikasi' : 'Buat Notifikasi Baru'"
      @close="showModal = false"
      @submit="saveNotification"
    >
      <div class="space-y-4">
        <div>
          <label for="notif-title" class="field-label">Judul Notifikasi <span class="text-red-700">*</span></label>
          <input id="notif-title" v-model="form.title" type="text" required placeholder="contoh: Fitur Baru - Manajemen Stok" class="field" />
        </div>
        <div>
          <label for="notif-body" class="field-label">Keterangan / Isi <span class="text-red-700">*</span></label>
          <textarea id="notif-body" v-model="form.body" rows="4" required placeholder="Jelaskan fitur atau pembaruan yang ingin disampaikan..." class="field resize-y"></textarea>
        </div>
        <label class="flex min-h-11 items-center gap-3 text-sm text-slate-800">
          <input type="checkbox" v-model="form.is_active" class="size-5 accent-brand-brown" />
          Aktif (tampilkan ke semua pengguna)
        </label>
      </div>

      <template #footer>
        <button type="button" class="btn btn-secondary" @click="showModal = false">Batal</button>
        <button type="submit" class="btn btn-primary" :disabled="saving || !form.title.trim() || !form.body.trim()">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
      </template>
    </ModalShell>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import PageHeader from '../components/PageHeader.vue';
import StatCard from '../components/StatCard.vue';
import RowAction from '../components/RowAction.vue';
import ModalShell from '../components/ModalShell.vue';
import { useAuth } from '../composables/useAuth.js';
import { showAlert, showConfirm } from '../composables/useAlert.js';

const { isAdmin } = useAuth();

const notifications = ref([]);
const loading = ref(true);
const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const form = ref({ title: '', body: '', is_active: true });

const activeCount = computed(() => notifications.value.filter(n => n.is_active).length);

const loadNotifications = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/api/notifications/admin/list');
    notifications.value = res.data;
  } catch (e) {
    showAlert('error', 'Gagal', 'Tidak dapat memuat notifikasi.');
  } finally {
    loading.value = false;
  }
};

const openCreate = () => {
  editingId.value = null;
  form.value = { title: '', body: '', is_active: true };
  showModal.value = true;
};

const openEdit = (n) => {
  editingId.value = n.id;
  form.value = { title: n.title, body: n.body, is_active: n.is_active };
  showModal.value = true;
};

const saveNotification = async () => {
  if (!form.value.title.trim() || !form.value.body.trim()) return;
  saving.value = true;
  try {
    if (editingId.value) {
      await axios.put(`/api/notifications/admin/${editingId.value}`, form.value);
      showAlert('success', 'Berhasil', 'Notifikasi diperbarui.');
    } else {
      await axios.post('/api/notifications/admin', form.value);
      showAlert('success', 'Berhasil', 'Notifikasi dibuat dan dikirim ke semua pengguna.');
    }
    showModal.value = false;
    await loadNotifications();
  } catch (e) {
    showAlert('error', 'Gagal', e.response?.data?.message || 'Tidak dapat menyimpan notifikasi.');
  } finally {
    saving.value = false;
  }
};

const toggleActive = async (n) => {
  try {
    await axios.put(`/api/notifications/admin/${n.id}`, {
      title: n.title,
      body: n.body,
      is_active: !n.is_active,
    });
    n.is_active = !n.is_active;
  } catch (e) {
    showAlert('error', 'Gagal', 'Tidak dapat mengubah status.');
  }
};

const confirmDelete = async (n) => {
  const ok = await showConfirm('Hapus Notifikasi', `Yakin hapus "${n.title}"? Tindakan ini tidak dapat dibatalkan.`);
  if (!ok) return;
  try {
    await axios.delete(`/api/notifications/admin/${n.id}`);
    notifications.value = notifications.value.filter(x => x.id !== n.id);
    showAlert('success', 'Berhasil', 'Notifikasi dihapus.');
  } catch (e) {
    showAlert('error', 'Gagal', 'Tidak dapat menghapus notifikasi.');
  }
};

const formatDate = (dateStr) => {
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

onMounted(() => {
  loadNotifications();
});
</script>
