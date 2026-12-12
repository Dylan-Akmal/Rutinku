import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import api, { TOKEN_KEY } from '@/lib/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem(TOKEN_KEY))
  const user = ref(null)

  const isLoggedIn = computed(() => Boolean(token.value))

  function setSession(data) {
    token.value = data.token
    user.value = data.user
    localStorage.setItem(TOKEN_KEY, data.token)
  }

  function clear() {
    token.value = null
    user.value = null
    localStorage.removeItem(TOKEN_KEY)
  }

  async function login(credentials) {
    const { data } = await api.post('/auth/login', { ...credentials, device_name: 'web' })
    setSession(data)
  }

  async function register(payload) {
    const { data } = await api.post('/auth/register', { ...payload, device_name: 'web' })
    setSession(data)
  }

  async function fetchMe() {
    if (!token.value || user.value) {
      return
    }
    const { data } = await api.get('/me')
    user.value = data.data
  }

  async function logout() {
    try {
      await api.post('/auth/logout')
    } finally {
      clear()
    }
  }

  return { token, user, isLoggedIn, login, register, fetchMe, logout, clear }
})