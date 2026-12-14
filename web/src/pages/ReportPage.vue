<script setup>
import { computed, onMounted, ref } from 'vue'
import api, { errorMessage } from '@/lib/api'
import { formatShortDate, parseDate, tint } from '@/utils/format'

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

function monthKey(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
}

const currentMonth = monthKey(new Date())
const month = ref(currentMonth)
const report = ref(null)
const loading = ref(true)
const error = ref('')

const monthLabel = computed(() => {
  const [year, m] = month.value.split('-').map(Number)
  return `${MONTHS[m - 1]} ${year}`
})

// Hari yang belum tiba di bulan berjalan tetap ditampilkan sebagai batang kosong.
const chartDays = computed(() => {
  if (!report.value) {
    return []
  }
  const [year, m] = month.value.split('-').map(Number)
  const lastDay = new Date(year, m, 0).getDate()
  const byDate = Object.fromEntries(report.value.days.map((day) => [day.date, day]))

  return Array.from({ length: lastDay }, (_, index) => {
    const date = `${month.value}-${String(index + 1).padStart(2, '0')}`
    return byDate[date] ?? { date, done: 0, partial: 0, missed: 0, upcoming: true }
  })
})

const maxTotal = computed(() => Math.max(1, ...chartDays.value.map((day) => day.done + day.partial + day.missed)))

function barHeight(value) {
  return `${(value / maxTotal.value) * 100}%`
}

function barTitle(day) {
  if (day.upcoming) {
    return `${formatShortDate(day.date)}: belum tiba`
  }
  const parts = [`${day.done} selesai`]
  if (day.partial > 0) {
    parts.push(`${day.partial} sebagian`)
  }
  parts.push(`${day.missed} terlewat`)
  return `${formatShortDate(day.date)}: ${parts.join(', ')}`
}

function isWeekend(date) {
  const day = parseDate(date).getDay()
  return day === 0 || day === 6
}

function progressLabel(habit) {
  const unit = habit.unit === 'week' ? 'minggu' : 'hari'
  return `${habit.completed}/${habit.scheduled} ${unit}`
}

function rateColor(rate) {
  if (rate === null || rate === undefined) {
    return 'text-slate-400'
  }
  if (rate >= 80) {
    return 'text-brand-600'
  }
  if (rate >= 50) {
    return 'text-amber-600'
  }
  return 'text-red-600'
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/reports/monthly', { params: { month: month.value } })
    report.value = data
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

function changeMonth(delta) {
  const [year, m] = month.value.split('-').map(Number)
  month.value = monthKey(new Date(year, m - 1 + delta, 1))
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <header class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Laporan</h1>
        <p class="text-sm text-slate-500">Ringkasan kebiasaanmu sepanjang bulan.</p>
      </div>
      <div class="flex items-center gap-1 rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-200">
        <button
          type="button"
          :disabled="loading"
          class="h-8 w-8 rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-30"
          aria-label="Bulan sebelumnya"
          @click="changeMonth(-1)"
        >‹</button>
        <span class="w-36 text-center text-sm font-bold text-slate-800">{{ monthLabel }}</span>
        <button
          type="button"
          :disabled="loading || month >= currentMonth"
          class="h-8 w-8 rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-30"
          aria-label="Bulan berikutnya"
          @click="changeMonth(1)"
        >›</button>
      </div>
    </header>

    <div v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>
    <p v-if="loading && !report" class="mt-6 text-sm text-slate-500">Memuat laporan...</p>

    <div v-if="report" :class="{ 'opacity-50': loading }">
      <section class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="stat">
          <p class="stat-label">Rata-rata keberhasilan</p>
          <p class="stat-value" :class="rateColor(report.overall.average_rate)">
            {{ report.overall.average_rate === null ? '—' : `${report.overall.average_rate}%` }}
          </p>
        </div>
        <div class="stat">
          <p class="stat-label">Hari tercapai</p>
          <p class="stat-value text-slate-900">{{ report.overall.completed_days }}</p>
          <p class="text-xs text-slate-400">gabungan semua kebiasaan</p>
        </div>
        <div class="stat">
          <p class="stat-label">Kebiasaan dipantau</p>
          <p class="stat-value text-slate-900">{{ report.overall.habit_count }}</p>
        </div>
      </section>

      <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="font-bold text-slate-900">Harian</h2>
          <div class="flex gap-4 text-xs text-slate-500">
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-[3px] bg-brand-500" />Selesai</span>
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-[3px] bg-brand-200" />Sebagian</span>
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-[3px] bg-red-200" />Terlewat</span>
          </div>
        </div>

        <div class="mt-5 overflow-x-auto">
          <div class="flex h-44 min-w-[620px] items-end gap-1">
            <div
              v-for="day in chartDays"
              :key="day.date"
              class="flex h-full flex-1 flex-col justify-end"
              :title="barTitle(day)"
            >
              <div v-if="day.upcoming || day.done + day.partial + day.missed === 0" class="h-1 rounded-sm bg-slate-100" />
              <template v-else>
                <div class="rounded-t-[3px] bg-red-200" :style="{ height: barHeight(day.missed) }" />
                <div class="bg-brand-200" :style="{ height: barHeight(day.partial) }" />
                <div class="bg-brand-500" :style="{ height: barHeight(day.done) }" />
              </template>
            </div>
          </div>
          <div class="mt-2 flex min-w-[620px] gap-1">
            <span
              v-for="day in chartDays"
              :key="day.date"
              class="flex-1 text-center text-[10px]"
              :class="isWeekend(day.date) ? 'font-semibold text-slate-500' : 'text-slate-400'"
            >{{ Number(day.date.slice(8)) }}</span>
          </div>
        </div>
      </section>

      <section class="mt-6 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <h2 class="px-6 pt-6 font-bold text-slate-900">Per kebiasaan</h2>

        <p v-if="report.habits.length === 0" class="px-6 py-8 text-sm text-slate-500">
          Belum ada kebiasaan yang berjalan di bulan ini.
        </p>

        <ul v-else class="mt-3 divide-y divide-slate-100">
          <li v-for="habit in report.habits" :key="habit.id" class="flex items-center gap-4 px-6 py-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-xl" :style="{ backgroundColor: tint(habit.color) }">
              {{ habit.emoji }}
            </span>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2">
                <RouterLink
                  :to="{ name: 'habit-detail', params: { id: habit.id } }"
                  class="truncate font-bold text-slate-900 hover:text-brand-600"
                >{{ habit.name }}</RouterLink>
                <span v-if="habit.is_archived" class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Diarsipkan</span>
              </div>
              <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full" :style="{ width: `${habit.rate ?? 0}%`, backgroundColor: habit.color }" />
              </div>
            </div>
            <div class="w-24 shrink-0 text-right">
              <p class="text-lg font-extrabold" :class="rateColor(habit.rate)">{{ habit.rate === null ? '—' : `${habit.rate}%` }}</p>
              <p class="text-xs text-slate-400">{{ progressLabel(habit) }}</p>
            </div>
          </li>
        </ul>
      </section>
    </div>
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
  @apply mt-1 text-2xl font-extrabold;
}
</style>