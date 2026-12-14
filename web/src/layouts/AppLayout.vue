<script setup>
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

// Halaman turunan (misalnya detail kebiasaan) tetap menyalakan menu induknya.
function isActive(name) {
  return route.name === name || route.meta.nav === name
}

// Menu lain ditambahkan seiring halaman selesai dibuat.
const navItems = [
  { name: 'today', label: 'Hari Ini', icon: '☀️' },
  { name: 'habits', label: 'Kebiasaan', icon: '📋' },
  { name: 'reports', label: 'Laporan', icon: '📊' },
  { name: 'circles', label: 'Lingkaran', icon: '👥' },
  { name: 'profile', label: 'Profil', icon: '👤' },
]

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen md:flex">
    <aside
      class="border-b border-slate-200 bg-white md:fixed md:inset-y-0 md:flex md:w-60 md:flex-col md:border-r md:border-b-0"
    >
      <div class="flex items-center justify-between px-5 py-4">
        <RouterLink to="/" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-slate-900">
          <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-500 text-white">✓</span>
          Rutinku
        </RouterLink>
        <button class="text-sm font-medium text-slate-500 hover:text-red-600 md:hidden" @click="logout">
          Keluar
        </button>
      </div>

      <nav class="flex gap-1 overflow-x-auto px-3 pb-3 md:flex-1 md:flex-col md:pb-0">
        <RouterLink
          v-for="item in navItems"
          :key="item.name"
          :to="{ name: item.name }"
          class="flex items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold transition"
          :class="isActive(item.name) ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100'"
        >
          <span aria-hidden="true">{{ item.icon }}</span>
          {{ item.label }}
        </RouterLink>
      </nav>

      <div class="hidden border-t border-slate-200 p-4 md:block">
        <p class="truncate text-sm font-semibold text-slate-800">{{ auth.user?.name }}</p>
        <p class="truncate text-xs text-slate-500">{{ auth.user?.email }}</p>
        <button class="mt-3 text-sm font-medium text-slate-500 hover:text-red-600" @click="logout">
          Keluar
        </button>
      </div>
    </aside>

    <main class="flex-1 md:ml-60">
      <div class="mx-auto max-w-5xl px-5 py-8">
        <RouterView />
      </div>
    </main>
  </div>
</template>