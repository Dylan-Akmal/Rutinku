<script setup>
import { computed, onMounted, ref } from 'vue'
import api, { errorMessage } from '@/lib/api'
import ConfirmModal from '@/components/ConfirmModal.vue'
import HabitFormModal from '@/components/HabitFormModal.vue'
import { frequencyLabel, tint } from '@/utils/format'
import { MAX_ACTIVE, goalLabel } from '@/utils/habit'

const status = ref('active')
const habits = ref([])
const counts = ref({ active: 0, archived: 0 })
const loading = ref(true)
const flash = ref(null)

const formHabit = ref(undefined) // undefined: tertutup, null: tambah baru, objek: ubah
const confirm = ref(null) // { habit, action }
const busy = ref(false)

const limitReached = computed(() => counts.value.active >= MAX_ACTIVE)

const confirmText = computed(() => {
  if (!confirm.value) {
    return null
  }
  const name = confirm.value.habit.name
  return {
    archive: {
      title: 'Arsipkan kebiasaan?',
      message: `"${name}" tidak akan muncul di Hari Ini, tapi riwayatnya tetap tersimpan dan bisa dipulihkan kapan saja.`,
      label: 'Arsipkan',
      danger: false,
    },
    delete: {
      title: 'Hapus kebiasaan permanen?',
      message: `"${name}" beserta seluruh riwayat check-in-nya akan dihapus dan tidak bisa dikembalikan.`,
      label: 'Hapus permanen',
      danger: true,
    },
  }[confirm.value.action]
})

function showFlash(text, type = 'success') {
  flash.value = { text, type }
  setTimeout(() => {
    flash.value = null
  }, 4000)
}

async function loadCounts() {
  const [active, archived] = await Promise.all([
    api.get('/habits', { params: { status: 'active' } }),
    api.get('/habits', { params: { status: 'archived' } }),
  ])
  counts.value = { active: active.data.meta.total, archived: archived.data.meta.total }
  return { active: active.data.data, archived: archived.data.data }
}

async function load() {
  loading.value = true
  try {
    const lists = await loadCounts()
    habits.value = lists[status.value]
  } catch (error) {
    showFlash(errorMessage(error), 'error')
  } finally {
    loading.value = false
  }
}

function switchTab(value) {
  status.value = value
  load()
}

function onSaved(response) {
  formHabit.value = undefined
  showFlash(response.message)
  load()
}

async function restore(habit) {
  try {
    const { data } = await api.post(`/habits/${habit.id}/restore`)
    showFlash(data.message)
    load()
  } catch (error) {
    showFlash(errorMessage(error), 'error')
  }
}

async function runConfirm() {
  const { habit, action } = confirm.value
  busy.value = true
  try {
    const { data } = action === 'archive'
      ? await api.post(`/habits/${habit.id}/archive`)
      : await api.delete(`/habits/${habit.id}`)
    showFlash(data.message)
    confirm.value = null
    load()
  } catch (error) {
    showFlash(errorMessage(error), 'error')
    confirm.value = null
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<template>
  <div>
    <header class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Kebiasaan</h1>
        <p class="mt-1 text-sm text-slate-500">{{ counts.active }} dari {{ MAX_ACTIVE }} kebiasaan aktif terpakai.</p>
      </div>
      <button
        type="button"
        :disabled="limitReached"
        :title="limitReached ? 'Arsipkan kebiasaan lain untuk menambah yang baru' : ''"
        class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50"
        @click="formHabit = null"
      >
        + Tambah kebiasaan
      </button>
    </header>

    <div
      v-if="flash"
      class="mt-6 rounded-lg px-4 py-3 text-sm"
      :class="flash.type === 'error' ? 'bg-red-50 text-red-700' : 'bg-brand-50 text-brand-700'"
    >{{ flash.text }}</div>

    <div class="mt-6 inline-flex rounded-xl bg-slate-100 p-1 text-sm font-semibold">
      <button
        type="button"
        class="rounded-lg px-4 py-1.5 transition"
        :class="status === 'active' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'"
        @click="switchTab('active')"
      >Aktif ({{ counts.active }})</button>
      <button
        type="button"
        class="rounded-lg px-4 py-1.5 transition"
        :class="status === 'archived' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'"
        @click="switchTab('archived')"
      >Arsip ({{ counts.archived }})</button>
    </div>

    <p v-if="loading" class="mt-6 text-sm text-slate-500">Memuat kebiasaan...</p>

    <p
      v-else-if="habits.length === 0"
      class="mt-6 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500"
    >
      {{ status === 'active' ? 'Belum ada kebiasaan aktif. Mulai dengan satu kebiasaan kecil.' : 'Belum ada kebiasaan yang diarsipkan.' }}
    </p>

    <ul v-else class="mt-6 divide-y divide-slate-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
      <li v-for="habit in habits" :key="habit.id" class="flex flex-wrap items-center gap-4 px-5 py-4">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-xl" :style="{ backgroundColor: tint(habit.color) }">
          {{ habit.emoji }}
        </span>

        <div class="min-w-0 flex-1">
            <RouterLink
            :to="{ name: 'habit-detail', params: { id: habit.id } }"
            class="block truncate font-bold text-slate-900 hover:text-brand-600"
          >{{ habit.name }}</RouterLink>
          <p class="text-xs text-slate-500">
            {{ frequencyLabel(habit) }} · {{ goalLabel(habit) }}
            <template v-if="habit.reminder_time"> · ⏰ {{ habit.reminder_time }}</template>
          </p>
        </div>

        <div class="flex gap-2 text-sm font-semibold">
          <template v-if="status === 'active'">
            <button type="button" class="rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100" @click="formHabit = habit">Ubah</button>
            <button type="button" class="rounded-lg px-3 py-1.5 text-slate-600 hover:bg-slate-100" @click="confirm = { habit, action: 'archive' }">Arsipkan</button>
          </template>
          <template v-else>
            <button
              type="button"
              :disabled="limitReached"
              class="rounded-lg px-3 py-1.5 text-brand-600 hover:bg-brand-50 disabled:opacity-40"
              @click="restore(habit)"
            >Pulihkan</button>
            <button type="button" class="rounded-lg px-3 py-1.5 text-red-600 hover:bg-red-50" @click="confirm = { habit, action: 'delete' }">Hapus</button>
          </template>
        </div>
      </li>
    </ul>

    <HabitFormModal
      v-if="formHabit !== undefined"
      :habit="formHabit"
      @close="formHabit = undefined"
      @saved="onSaved"
    />

    <ConfirmModal
      v-if="confirm"
      :title="confirmText.title"
      :message="confirmText.message"
      :confirm-label="confirmText.label"
      :danger="confirmText.danger"
      :busy="busy"
      @confirm="runConfirm"
      @close="confirm = null"
    />
  </div>
</template>