<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api, { errorMessage } from '@/lib/api'
import HabitFormModal from '@/components/HabitFormModal.vue'
import HabitHeatmap from '@/components/HabitHeatmap.vue'
import { formatShortDate, frequencyLabel, streakLabel, tint } from '@/utils/format'
import { goalLabel } from '@/utils/habit'

const route = useRoute()

const habit = ref(null)
const stats = ref(null)
const heatmap = ref(null)
const year = ref(new Date().getFullYear())
const loading = ref(true)
const heatmapLoading = ref(false)
const error = ref('')
const editing = ref(false)

const currentYear = new Date().getFullYear()
const firstYear = computed(() => (habit.value ? Number(habit.value.start_date.slice(0, 4)) : currentYear))

const rateLabel = computed(() => {
  if (!stats.value || stats.value.completion_rate === null) {
    return '—'
  }
  return `${stats.value.completion_rate}%`
})

const rateWindow = computed(() => (stats.value?.rate_window === '12_weeks' ? '12 minggu terakhir' : '30 hari terakhir'))

async function loadHabit() {
  const { data } = await api.get(`/habits/${route.params.id}`)
  habit.value = data.data
  stats.value = data.stats
}

async function loadHeatmap() {
  heatmapLoading.value = true
  try {
    const { data } = await api.get(`/habits/${route.params.id}/heatmap`, { params: { year: year.value } })
    heatmap.value = data
  } finally {
    heatmapLoading.value = false
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    await Promise.all([loadHabit(), loadHeatmap()])
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

function changeYear(delta) {
  year.value += delta
  loadHeatmap().catch((e) => {
    error.value = errorMessage(e)
  })
}

function onSaved() {
  editing.value = false
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'habits' }" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← Kebiasaan</RouterLink>

    <div v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>
    <p v-if="loading" class="mt-6 text-sm text-slate-500">Memuat kebiasaan...</p>

    <template v-else-if="habit">
      <header class="mt-4 flex flex-wrap items-center gap-4">
        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl text-3xl" :style="{ backgroundColor: tint(habit.color) }">
          {{ habit.emoji }}
        </span>
        <div class="min-w-0 flex-1">
          <h1 class="truncate text-2xl font-extrabold text-slate-900">{{ habit.name }}</h1>
          <p class="text-sm text-slate-500">
            {{ frequencyLabel(habit) }} · {{ goalLabel(habit) }} · mulai {{ formatShortDate(habit.start_date) }}
          </p>
        </div>
        <span v-if="habit.is_archived" class="rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-600">Diarsipkan</span>
        <button
          v-else
          type="button"
          class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-white"
          @click="editing = true"
        >Ubah</button>
      </header>

      <section class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat">
          <p class="stat-label">Streak saat ini</p>
          <p class="stat-value text-orange-600">🔥 {{ streakLabel(stats.current_streak, stats.streak_unit) }}</p>
        </div>
        <div class="stat">
          <p class="stat-label">Streak terpanjang</p>
          <p class="stat-value">{{ streakLabel(stats.longest_streak, stats.streak_unit) }}</p>
        </div>
        <div class="stat">
          <p class="stat-label">Keberhasilan</p>
          <p class="stat-value text-brand-600">{{ rateLabel }}</p>
          <p class="text-xs text-slate-400">{{ rateWindow }}</p>
        </div>
        <div class="stat">
          <p class="stat-label">Total selesai</p>
          <p class="stat-value">{{ stats.total_completions }} <span class="text-base font-semibold text-slate-400">hari</span></p>
        </div>
      </section>

      <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h2 class="font-bold text-slate-900">Riwayat {{ year }}</h2>
            <p v-if="heatmap" class="text-sm text-slate-500">
              {{ heatmap.summary.done }} hari selesai · {{ heatmap.summary.missed }} hari terlewat
              <template v-if="heatmap.summary.partial > 0"> · {{ heatmap.summary.partial }} hari sebagian</template>
            </p>
          </div>
          <div class="flex items-center gap-1">
            <button
              type="button"
              :disabled="year <= firstYear || heatmapLoading"
              class="h-8 w-8 rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-30"
              aria-label="Tahun sebelumnya"
              @click="changeYear(-1)"
            >‹</button>
            <span class="w-12 text-center text-sm font-semibold text-slate-700">{{ year }}</span>
            <button
              type="button"
              :disabled="year >= currentYear || heatmapLoading"
              class="h-8 w-8 rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-30"
              aria-label="Tahun berikutnya"
              @click="changeYear(1)"
            >›</button>
          </div>
        </div>

        <div class="mt-5" :class="{ 'opacity-50': heatmapLoading }">
          <HabitHeatmap
            v-if="heatmap"
            :days="heatmap.days"
            :color="habit.color"
            :target-count="habit.target_count"
            :unit="habit.unit"
          />
        </div>
      </section>
    </template>

    <HabitFormModal v-if="editing" :habit="habit" @close="editing = false" @saved="onSaved" />
  </div>
</template>

<style scoped>
@reference "../style.css";

.stat {
  @apply rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200;
}

.stat-label {
  @apply text-sm font-semibold text-slate-500;
}

.stat-value {
  @apply mt-1 text-2xl font-extrabold text-slate-900;
}
</style>