<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api, { errorMessage } from '@/lib/api'
import BaseModal from '@/components/BaseModal.vue'
import CircleFormModal from '@/components/CircleFormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import { formatShortDate, streakLabel, tint } from '@/utils/format'

const route = useRoute()
const router = useRouter()

const circle = ref(null)
const loading = ref(true)
const error = ref('')
const flash = ref(null)
const copied = ref(false)

const renaming = ref(false)
const confirm = ref(null) // { title, message, label, danger, run }
const busy = ref(false)

const sharing = ref(false)
const myHabits = ref([])
const shareLoading = ref(false)

const me = computed(() => circle.value?.members.find((member) => member.is_me))
const sharedIds = computed(() => new Set((me.value?.habits ?? []).map((habit) => habit.id)))
const shareable = computed(() => myHabits.value.filter((habit) => !sharedIds.value.has(habit.id)))

const DOT_COLORS = {
  missed: '#fecaca',
  rest: '#e2e8f0',
}

const STATUS_LABELS = {
  done: 'selesai',
  partial: 'sebagian',
  missed: 'terlewat',
  rest: 'tidak terjadwal',
  pending: 'belum selesai',
  before_start: 'belum dimulai',
}

function dotStyle(day, color) {
  if (day.status === 'done') {
    return { backgroundColor: color }
  }
  if (day.status === 'partial') {
    return { backgroundColor: `${color}66` }
  }
  if (day.status === 'pending') {
    return { backgroundColor: '#ffffff', boxShadow: `inset 0 0 0 1.5px ${color}` }
  }
  return { backgroundColor: DOT_COLORS[day.status] ?? '#f1f5f9' }
}

function dotTitle(day) {
  return `${formatShortDate(day.date)}: ${STATUS_LABELS[day.status] ?? day.status}`
}

function todayLabel(habit) {
  if (habit.goal_type === 'count') {
    return `${habit.today.count}/${habit.target_count}${habit.unit ? ` ${habit.unit}` : ''}`
  }
  return habit.today.is_completed ? 'Selesai' : 'Belum'
}

function initials(name) {
  return name.split(' ').filter(Boolean).slice(0, 2).map((word) => word[0].toUpperCase()).join('')
}

function showFlash(text, type = 'success') {
  flash.value = { text, type }
  setTimeout(() => {
    flash.value = null
  }, 4000)
}

async function load() {
  try {
    const { data } = await api.get(`/circles/${route.params.id}`)
    circle.value = data.data
  } catch (e) {
    error.value = e.response?.status === 404 ? 'Lingkaran tidak ditemukan atau kamu bukan anggotanya.' : errorMessage(e)
  } finally {
    loading.value = false
  }
}

async function copyCode() {
  try {
    await navigator.clipboard.writeText(circle.value.invite_code)
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 2000)
  } catch {
    showFlash('Gagal menyalin. Salin kodenya secara manual.', 'error')
  }
}

async function openShare() {
  sharing.value = true
  shareLoading.value = true
  try {
    const { data } = await api.get('/habits', { params: { status: 'active' } })
    myHabits.value = data.data
  } catch (e) {
    showFlash(errorMessage(e), 'error')
    sharing.value = false
  } finally {
    shareLoading.value = false
  }
}

async function share(habit) {
  try {
    const { data } = await api.post(`/circles/${circle.value.id}/habits`, { habit_id: habit.id })
    showFlash(data.message)
    await load()
  } catch (e) {
    showFlash(errorMessage(e), 'error')
  }
}

async function unshare(habit) {
  try {
    const { data } = await api.delete(`/circles/${circle.value.id}/habits/${habit.id}`)
    showFlash(data.message)
    await load()
  } catch (e) {
    showFlash(errorMessage(e), 'error')
  }
}

function askRegenerate() {
  confirm.value = {
    title: 'Buat kode undangan baru?',
    message: 'Kode lama langsung tidak berlaku. Anggota yang sudah bergabung tidak terpengaruh.',
    label: 'Buat kode baru',
    danger: false,
    run: async () => {
      const { data } = await api.post(`/circles/${circle.value.id}/invite-code`)
      circle.value.invite_code = data.data.invite_code
      showFlash(data.message)
    },
  }
}

function askRemove(member) {
  confirm.value = {
    title: 'Keluarkan anggota?',
    message: `${member.name} akan dikeluarkan dan kebiasaan yang dia bagikan tidak lagi tampil di sini.`,
    label: 'Keluarkan',
    danger: true,
    run: async () => {
      const { data } = await api.delete(`/circles/${circle.value.id}/members/${member.id}`)
      showFlash(data.message)
      await load()
    },
  }
}

function askLeave() {
  confirm.value = {
    title: 'Keluar dari lingkaran?',
    message: `Kebiasaanmu tidak lagi dibagikan ke "${circle.value.name}". Kamu bisa bergabung lagi dengan kode undangan.`,
    label: 'Keluar',
    danger: true,
    run: async () => {
      await api.post(`/circles/${circle.value.id}/leave`)
      router.push({ name: 'circles' })
    },
  }
}

function askDelete() {
  confirm.value = {
    title: 'Hapus lingkaran?',
    message: `"${circle.value.name}" akan dihapus untuk semua anggota. Kebiasaan masing-masing anggota tetap aman.`,
    label: 'Hapus lingkaran',
    danger: true,
    run: async () => {
      await api.delete(`/circles/${circle.value.id}`)
      router.push({ name: 'circles' })
    },
  }
}

async function runConfirm() {
  busy.value = true
  try {
    await confirm.value.run()
  } catch (e) {
    showFlash(errorMessage(e), 'error')
  } finally {
    busy.value = false
    confirm.value = null
  }
}

function onRenamed(response) {
  renaming.value = false
  circle.value.name = response.data.name
  showFlash(response.message)
}

onMounted(load)
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'circles' }" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← Lingkaran</RouterLink>

    <div v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>
    <p v-if="loading" class="mt-6 text-sm text-slate-500">Memuat lingkaran...</p>

    <template v-else-if="circle">
      <header class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
          <h1 class="truncate text-2xl font-extrabold text-slate-900">{{ circle.name }}</h1>
          <p class="text-sm text-slate-500">👥 {{ circle.member_count }}/{{ circle.max_members }} anggota</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm font-semibold">
          <template v-if="circle.is_owner">
            <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-white" @click="renaming = true">Ubah nama</button>
            <button type="button" class="rounded-lg px-3 py-2 text-red-600 hover:bg-red-50" @click="askDelete">Hapus lingkaran</button>
          </template>
          <button v-else type="button" class="rounded-lg px-3 py-2 text-red-600 hover:bg-red-50" @click="askLeave">Keluar</button>
        </div>
      </header>

      <div
        v-if="flash"
        class="mt-6 rounded-lg px-4 py-3 text-sm"
        :class="flash.type === 'error' ? 'bg-red-50 text-red-700' : 'bg-brand-50 text-brand-700'"
      >{{ flash.text }}</div>

      <section class="mt-6 flex flex-wrap items-center gap-4 rounded-2xl bg-brand-50 p-5 ring-1 ring-brand-100">
        <div class="flex-1">
          <p class="text-sm font-semibold text-brand-700">Kode undangan</p>
          <p class="mt-1 font-mono text-2xl font-bold tracking-[0.3em] text-slate-900">{{ circle.invite_code }}</p>
          <p class="mt-1 text-xs text-slate-500">Bagikan kode ini ke teman. Mereka bergabung lewat tombol "Gabung dengan kode".</p>
        </div>
        <div class="flex gap-2 text-sm font-semibold">
          <button type="button" class="rounded-lg bg-white px-4 py-2 text-brand-700 shadow-sm hover:bg-brand-100" @click="copyCode">
            {{ copied ? 'Tersalin ✓' : 'Salin kode' }}
          </button>
          <button v-if="circle.is_owner" type="button" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-white" @click="askRegenerate">Buat kode baru</button>
        </div>
      </section>

      <ul class="mt-6 space-y-4">
        <li v-for="member in circle.members" :key="member.id" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
          <div class="flex flex-wrap items-center gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-slate-800 text-sm font-bold text-white">{{ initials(member.name) }}</span>
            <div class="min-w-0 flex-1">
              <p class="flex flex-wrap items-center gap-2 font-bold text-slate-900">
                {{ member.name }}
                <span v-if="member.is_me" class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">Kamu</span>
                <span v-if="member.is_owner" class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">Pemilik</span>
              </p>
              <p class="text-xs text-slate-500">Bergabung {{ formatShortDate(member.joined_at.slice(0, 10)) }}</p>
            </div>
            <button
              v-if="member.is_me"
              type="button"
              class="rounded-lg bg-brand-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-600"
              @click="openShare"
            >+ Bagikan kebiasaan</button>
            <button
              v-else-if="circle.is_owner"
              type="button"
              class="rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-500 hover:bg-red-50 hover:text-red-600"
              @click="askRemove(member)"
            >Keluarkan</button>
          </div>

          <p v-if="member.habits.length === 0" class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
            {{ member.is_me ? 'Kamu belum membagikan kebiasaan ke lingkaran ini.' : 'Belum membagikan kebiasaan.' }}
          </p>

          <ul v-else class="mt-4 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-100">
            <li v-for="habit in member.habits" :key="habit.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
              <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-lg" :style="{ backgroundColor: tint(habit.color) }">{{ habit.emoji }}</span>
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-slate-900">{{ habit.name }}</p>
                <p class="text-xs text-slate-500">
                  Hari ini:
                  <span :class="habit.today.is_completed ? 'font-semibold text-brand-600' : ''">{{ todayLabel(habit) }}</span>
                  · 🔥 {{ streakLabel(habit.current_streak, habit.streak_unit) }}
                </p>
              </div>
              <div class="flex gap-1" aria-label="7 hari terakhir">
                <span
                  v-for="day in habit.last_7_days"
                  :key="day.date"
                  class="h-4 w-4 rounded"
                  :style="dotStyle(day, habit.color)"
                  :title="dotTitle(day)"
                />
              </div>
              <button
                v-if="member.is_me"
                type="button"
                class="rounded-lg px-2 py-1 text-xs font-semibold text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                @click="unshare(habit)"
              >Berhenti bagikan</button>
            </li>
          </ul>
        </li>
      </ul>
    </template>

    <CircleFormModal v-if="renaming" mode="rename" :circle="circle" @close="renaming = false" @saved="onRenamed" />

    <BaseModal v-if="sharing" title="Bagikan kebiasaan" @close="sharing = false">
      <p class="text-sm text-slate-500">Anggota lain hanya melihat nama, progres hari ini, streak, dan 7 hari terakhir. Catatan dan jam pengingat tidak ikut dibagikan.</p>
      <p v-if="shareLoading" class="mt-4 text-sm text-slate-500">Memuat kebiasaan...</p>
      <p v-else-if="shareable.length === 0" class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">Semua kebiasaan aktifmu sudah dibagikan ke lingkaran ini.</p>
      <ul v-else class="mt-4 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200">
        <li v-for="habit in shareable" :key="habit.id" class="flex items-center gap-3 px-4 py-3">
          <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-lg" :style="{ backgroundColor: tint(habit.color) }">{{ habit.emoji }}</span>
          <p class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900">{{ habit.name }}</p>
          <button type="button" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-brand-600 hover:bg-brand-50" @click="share(habit)">Bagikan</button>
        </li>
      </ul>
    </BaseModal>

    <ConfirmModal
      v-if="confirm"
      :title="confirm.title"
      :message="confirm.message"
      :confirm-label="confirm.label"
      :danger="confirm.danger"
      :busy="busy"
      @close="confirm = null"
      @confirm="runConfirm"
    />
  </div>
</template>