import { reactive } from 'vue';

// Pesan error per field untuk formulir. Dipakai bersama FormField.
//   const { errors, clear, setFromResponse } = useFormErrors();
//   errors.code = 'Kode wajib diisi';              // validasi di sisi klien
//   if (!setFromResponse(e)) showAlert(...);       // 422 Laravel dipetakan ke field; selain itu tampilkan alert
export function useFormErrors() {
  const errors = reactive({});

  const clear = (field) => {
    if (field) { delete errors[field]; return; }
    Object.keys(errors).forEach(k => delete errors[k]);
  };

  // Mengembalikan true bila ada pesan per field yang bisa ditampilkan di bawah isian.
  const setFromResponse = (error) => {
    const bag = error?.response?.status === 422 ? error.response.data?.errors : null;
    if (!bag) return false;
    clear();
    Object.entries(bag).forEach(([field, messages]) => {
      errors[field] = Array.isArray(messages) ? messages[0] : String(messages);
    });
    return Object.keys(errors).length > 0;
  };

  return { errors, clear, setFromResponse };
}
