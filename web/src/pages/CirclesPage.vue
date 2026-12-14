<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { errorMessage } from '@/lib/api'
import CircleFormModal from '@/components/CircleFormModal.vue'

const router = useRouter()

const circles = ref([])
const maxCircles = ref(5)
const loading = ref(true)
const error = ref('')
const modal = ref(null) // 'create' | 'join' | null

const limitReached = computed(() => circles.value.length >= maxCircles.value)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/circles')
    circles.value = data.data
    maxCircles.value = data.meta?.max_circles ?? 5
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

function onSaved(response) {
  modal.value = null
  router.push({ name: 'circle-detail', params: { id: response.data.id } })
}

onMounted(load)
</script>

<template>
  <div>
    <header class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Lingkaran</h1>
        <p class="mt-1 text-sm text-slate-500">Saling pantau progres bersama teman. {{ circles.length }} dari {{ maxCircles }} lingkaran terpakai.</p>
      </div>
      <div class="flex gap-2">
        <button
          type="button"
          :disabled="limitReached"
          class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
          @click="modal = 'join'"
        >Gabung dengan kode</button>
        <button
          type="button"
          :disabled="limitReached"
          class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50"
          @click="modal = 'create'"
        >+ Buat lingkaran</button>
      </div>
    </header>

    <div v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>
    <p v-if="loading" class="mt-6 text-sm text-slate-500">Memuat lingkaran...</p>

    <div
      v-else-if="circles.length === 0"
      class="mt-6 rounded-2xl border border-dashed border-slate-300 p-10 text-center"
    >
      <p class="text-3xl">👥</p>
      <p class="mt-2 font-bold text-slate-800">Belum ada lingkaran</p>
      <p class="mt-1 text-sm text-slate-500">Buat lingkaran lalu bagikan kodenya, atau gabung dengan kode dari temanmu.</p>
    </div>

    <ul v-else class="mt-6 grid gap-4 sm:grid-cols-2">
      <li v-for="circle in circles" :key="circle.id">
        <RouterLink
          :to="{ name: 'circle-detail', params: { id: circle.id } }"
          class="block rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:ring-brand-500"
        >
          <div class="flex items-start justify-between gap-3">
            <p class="truncate text-lg font-bold text-slate-900">{{ circle.name }}</p>
            <span v-if="circle.is_owner" class="shrink-0 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">Pemilik</span>
          </div>
          <p class="mt-1 text-sm text-slate-500">👥 {{ circle.member_count }}/{{ circle.max_members }} anggota</p>
        </RouterLink>
      </li>
    </ul>

    <CircleFormModal v-if="modal" :mode="modal" @close="modal = null" @saved="onSaved" />
  </div>
</template>