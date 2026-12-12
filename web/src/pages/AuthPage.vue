<script setup>
import { computed, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { errorMessage, fieldErrors } from '@/lib/api'

const props = defineProps({
  mode: { type: String, default: 'login' },
})

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const isRegister = computed(() => props.mode === 'register')

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})
const errors = ref({})
const message = ref('')
const loading = ref(false)

function fillDemo() {
  form.email = 'leeah@rutinku.test'
  form.password = 'rahasia123'
}

async function submit() {
  loading.value = true
  errors.value = {}
  message.value = ''

  try {
    if (isRegister.value) {
      await auth.register({ ...form })
    } else {
      await auth.login({ email: form.email, password: form.password })
    }
    router.push(route.query.redirect || { name: 'today' })
  } catch (error) {
    errors.value = fieldErrors(error)
    if (Object.keys(errors.value).length === 0) {
      message.value = errorMessage(error)
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-2">
    <section class="hidden flex-col justify-between bg-brand-600 p-12 text-white lg:flex">
      <div class="flex items-center gap-2 text-xl font-extrabold">
        <span class="grid h-9 w-9 place-items-center rounded-lg bg-white text-brand-600">✓</span>
        Rutinku
      </div>
      <div>
        <h1 class="text-4xl font-extrabold leading-tight">Kebiasaan kecil,<br />dijaga setiap hari.</h1>
        <p class="mt-4 max-w-md text-brand-100">
          Catat kebiasaanmu, jaga streak, lihat polanya dalam heatmap, dan saling menyemangati bersama teman di Lingkaran.
        </p>
      </div>
      <p class="text-sm text-brand-200">Laravel 12 · Vue 3 · Flutter</p>
    </section>

    <section class="flex items-center justify-center p-6">
      <div class="w-full max-w-sm">
        <div class="mb-8 flex items-center gap-2 text-xl font-extrabold lg:hidden">
          <span class="grid h-9 w-9 place-items-center rounded-lg bg-brand-500 text-white">✓</span>
          Rutinku
        </div>

        <h2 class="text-2xl font-bold text-slate-900">{{ isRegister ? 'Buat akun' : 'Masuk' }}</h2>
        <p class="mt-1 text-sm text-slate-500">
          {{ isRegister ? 'Mulai membangun kebiasaan baikmu.' : 'Selamat datang kembali.' }}
        </p>

        <div v-if="message" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ message }}</div>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
          <div v-if="isRegister">
            <label for="name" class="text-sm font-semibold text-slate-700">Nama</label>
            <input id="name" v-model="form.name" type="text" autocomplete="name" class="input" />
            <p v-if="errors.name" class="error">{{ errors.name }}</p>
          </div>

          <div>
            <label for="email" class="text-sm font-semibold text-slate-700">Email</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" class="input" />
            <p v-if="errors.email" class="error">{{ errors.email }}</p>
          </div>

          <div>
            <label for="password" class="text-sm font-semibold text-slate-700">Kata sandi</label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              :autocomplete="isRegister ? 'new-password' : 'current-password'"
              class="input"
            />
            <p v-if="errors.password" class="error">{{ errors.password }}</p>
          </div>

          <div v-if="isRegister">
            <label for="password_confirmation" class="text-sm font-semibold text-slate-700">Ulangi kata sandi</label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              type="password"
              autocomplete="new-password"
              class="input"
            />
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="w-full rounded-lg bg-brand-500 px-4 py-2.5 font-semibold text-white transition hover:bg-brand-600 disabled:opacity-60"
          >
            {{ loading ? 'Memproses...' : isRegister ? 'Daftar' : 'Masuk' }}
          </button>
        </form>

        <button
          v-if="!isRegister"
          type="button"
          class="mt-3 w-full rounded-lg border border-dashed border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-white"
          @click="fillDemo"
        >
          Isi akun demo (leeah@rutinku.test)
        </button>

        <p class="mt-6 text-center text-sm text-slate-500">
          <template v-if="isRegister">
            Sudah punya akun?
            <RouterLink :to="{ name: 'login' }" class="font-semibold text-brand-600">Masuk</RouterLink>
          </template>
          <template v-else>
            Belum punya akun?
            <RouterLink :to="{ name: 'register' }" class="font-semibold text-brand-600">Daftar</RouterLink>
          </template>
        </p>
      </div>
    </section>
  </div>
</template>

<style scoped>
@reference "../style.css";

.input {
  @apply mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100;
}

.error {
  @apply mt-1 text-xs text-red-600;
}
</style>