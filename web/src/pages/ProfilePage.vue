<script setup>
import { reactive, ref } from 'vue'
import api, { errorMessage, fieldErrors } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const profile = reactive({
  name: auth.user?.name ?? '',
  email: auth.user?.email ?? '',
  weekly_recap: auth.user?.weekly_recap ?? true,
})
const profileErrors = ref({})
const profileFlash = ref(null)
const savingProfile = ref(false)

const password = reactive({ current_password: '', password: '', password_confirmation: '' })
const passwordErrors = ref({})
const passwordFlash = ref(null)
const savingPassword = ref(false)

async function saveProfile() {
  savingProfile.value = true
  profileErrors.value = {}
  profileFlash.value = null
  try {
    const { data } = await api.put('/me', { ...profile })
    auth.user = data.user
    Object.assign(profile, { name: data.user.name, email: data.user.email, weekly_recap: data.user.weekly_recap })
    profileFlash.value = { type: 'success', text: data.message }
  } catch (e) {
    profileErrors.value = fieldErrors(e)
    if (Object.keys(profileErrors.value).length === 0) {
      profileFlash.value = { type: 'error', text: errorMessage(e) }
    }
  } finally {
    savingProfile.value = false
  }
}

async function savePassword() {
  savingPassword.value = true
  passwordErrors.value = {}
  passwordFlash.value = null
  try {
    const { data } = await api.put('/me/password', { ...password })
    Object.assign(password, { current_password: '', password: '', password_confirmation: '' })
    passwordFlash.value = { type: 'success', text: data.message }
  } catch (e) {
    passwordErrors.value = fieldErrors(e)
    if (Object.keys(passwordErrors.value).length === 0) {
      passwordFlash.value = { type: 'error', text: errorMessage(e) }
    }
  } finally {
    savingPassword.value = false
  }
}
</script>

<template>
  <div class="max-w-2xl">
    <h1 class="text-2xl font-extrabold text-slate-900">Profil</h1>
    <p class="mt-1 text-sm text-slate-500">Atur data akun dan pengaturan pemberitahuanmu.</p>

    <form class="card mt-6" @submit.prevent="saveProfile">
      <h2 class="font-bold text-slate-900">Data akun</h2>

      <div
        v-if="profileFlash"
        class="mt-4 rounded-lg px-4 py-3 text-sm"
        :class="profileFlash.type === 'error' ? 'bg-red-50 text-red-700' : 'bg-brand-50 text-brand-700'"
      >{{ profileFlash.text }}</div>

      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
          <label for="profile-name" class="label">Nama</label>
          <input id="profile-name" v-model="profile.name" type="text" maxlength="100" autocomplete="name" class="input" />
          <p v-if="profileErrors.name" class="error">{{ profileErrors.name }}</p>
        </div>
        <div>
          <label for="profile-email" class="label">Email</label>
          <input id="profile-email" v-model="profile.email" type="email" autocomplete="email" class="input" />
          <p v-if="profileErrors.email" class="error">{{ profileErrors.email }}</p>
        </div>
      </div>

      <label class="mt-5 flex cursor-pointer items-start gap-4 rounded-xl bg-slate-50 p-4">
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-semibold text-slate-800">Rekap mingguan lewat email</span>
          <span class="block text-xs text-slate-500">Ringkasan progres minggu lalu dikirim setiap Senin pukul 07.00.</span>
          <span v-if="profileErrors.weekly_recap" class="error block">{{ profileErrors.weekly_recap }}</span>
        </span>
        <input v-model="profile.weekly_recap" type="checkbox" class="peer sr-only" />
        <span
          class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-brand-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-200 after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"
          aria-hidden="true"
        />
      </label>

      <div class="mt-5 flex justify-end">
        <button type="submit" :disabled="savingProfile" class="btn">
          {{ savingProfile ? 'Menyimpan...' : 'Simpan perubahan' }}
        </button>
      </div>
    </form>

    <form class="card mt-6" @submit.prevent="savePassword">
      <h2 class="font-bold text-slate-900">Ganti kata sandi</h2>
      <p class="mt-1 text-xs text-slate-500">Setelah diganti, sesi di perangkat lain otomatis dikeluarkan.</p>

      <div
        v-if="passwordFlash"
        class="mt-4 rounded-lg px-4 py-3 text-sm"
        :class="passwordFlash.type === 'error' ? 'bg-red-50 text-red-700' : 'bg-brand-50 text-brand-700'"
      >{{ passwordFlash.text }}</div>

      <div class="mt-4 space-y-4">
        <div>
          <label for="current-password" class="label">Kata sandi lama</label>
          <input id="current-password" v-model="password.current_password" type="password" autocomplete="current-password" class="input" />
          <p v-if="passwordErrors.current_password" class="error">{{ passwordErrors.current_password }}</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="new-password" class="label">Kata sandi baru</label>
            <input id="new-password" v-model="password.password" type="password" autocomplete="new-password" class="input" />
            <p v-if="passwordErrors.password" class="error">{{ passwordErrors.password }}</p>
          </div>
          <div>
            <label for="confirm-password" class="label">Ulangi kata sandi baru</label>
            <input id="confirm-password" v-model="password.password_confirmation" type="password" autocomplete="new-password" class="input" />
          </div>
        </div>
      </div>

      <div class="mt-5 flex justify-end">
        <button
          type="submit"
          :disabled="savingPassword || !password.current_password || !password.password"
          class="btn"
        >{{ savingPassword ? 'Menyimpan...' : 'Ganti kata sandi' }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
@reference "../style.css";

.card {
  @apply rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200;
}

.label {
  @apply text-sm font-semibold text-slate-700;
}

.input {
  @apply mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100;
}

.error {
  @apply mt-1 text-xs text-red-600;
}

.btn {
  @apply rounded-lg bg-brand-500 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-600 disabled:opacity-60;
}
</style>