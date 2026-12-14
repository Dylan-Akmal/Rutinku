import axios from 'axios'

export const TOKEN_KEY = 'rutinku_token'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000/api',
  // Tanpa batas waktu, request yang menggantung (misalnya MySQL mati) membuat halaman kosong selamanya.
  timeout: 15000,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

/**
 * Pesan yang aman ditampilkan ke pengguna dari error Axios.
 */
export function errorMessage(error, fallback = 'Terjadi kesalahan. Coba lagi.') {
  if (error?.code === 'ECONNABORTED') {
    return 'Server terlalu lama merespons. Pastikan backend dan database sudah berjalan, lalu coba lagi.'
  }
  if (!error?.response) {
    return 'Tidak bisa terhubung ke server. Pastikan backend sudah berjalan.'
  }
  return error.response.data?.message ?? fallback
}

/**
 * Error validasi Laravel diubah menjadi { field: 'pesan pertama' }.
 */
export function fieldErrors(error) {
  const errors = error?.response?.data?.errors ?? {}
  return Object.fromEntries(Object.entries(errors).map(([field, messages]) => [field, messages[0]]))
}

export default api