<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { errorMessage } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import { formatLongDate, frequencyLabel, streakLabel, tint } from '@/utils/format'

const auth = useAuthStore()

const today = ref(null)
const loading = ref(true)
const error = ref('')
const busy = reactive({})

const percent = computed(() => {
  const summary = today.value?.summary
  if (!summary || summary.total === 0) {
    return 0
  }
  return Math.round((summary.done / summary.total) * 100)
})

async function load({ silent = false } = {}) {
  if (!silent) {
    loading.value = true
  }
  error.value = ''

  try {
    const { data } = await api.get('/today')
    today.value = data
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}

async function setCount(item, count) {
  busy[item.id] = true
  error.value = ''
  const url = `/habits/${item.id}/check-ins/${today.value.date}`

  try {
    if (count <= 0) {
      await api.delete(url)
    } else {
      await api.put(url, { count })
    }
    // Muat ulang agar streak dan ringkasan ikut diperbarui dari server.
    await load({ silent: true })
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    busy[item.id] = false
  }
}

function toggle(item) {
  setCount(item, item.progress.count >= 1 ? 0 : 1)
}

function change(item, delta) {
  setCount(item, Math.min(Math.max(item.progress.count + delta, 0), 999))
}

function barWidth(item) {
  return `${Math.min(100, Math.round((item.progress.count / item.target_count) * 100))}%`
}

onMounted(load)
</script>

<template>
  <div>
    <header class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <p class="text-sm font-medium text-slate-500">{{ today ? formatLongDate(today.date) : ' ' }}</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Halo, {{ auth.user?.name ?? 'teman' }} 👋</h1>
      </div>
    </header>

    <div v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</div>

    <div v-if="loading" class="mt-8 text-sm text-slate-500">Memuat kebiasaan hari ini...</div>

    <template v-else-if="today">
      <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="flex items-end justify-between gap-4">
          <div>
            <p class="text-sm font-semibold text-slate-500">Progres hari ini</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-900">
              {{ today.summary.done }}
              <span class="text-lg font-semibold text-slate-400">dari {{ today.summary.total }} selesai</span>
            </p>
          </div>
          <p class="text-3xl font-extrabold text-brand-600">{{ percent }}%</p>
        </div>
        <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
          <div class="h-full rounded-full bg-brand-500 transition-all duration-500" :style="{ width: `${percent}%` }" />
        </div>
      </section>

      <p v-if="today.data.length === 0" class="mt-8 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500">
        Tidak ada kebiasaan yang terjadwal hari ini. Nikmati harimu! 🌿
      </p>

      <section class="mt-6 grid gap-4 sm:grid-cols-2">
        <article
          v-for="item in today.data"
          :key="item.id"
          class="rounded-2xl bg-white p-5 shadow-sm ring-1 transition"
          :class="item.progress.is_done ? 'ring-brand-200' : 'ring-slate-200'"
        >
          <div class="flex items-start gap-4">
            <span
              class="grid h-12 w-12 shrink-0 place-items-center rounded-xl text-2xl"
              :style="{ backgroundColor: tint(item.color) }"
            >{{ item.emoji }}</span>

            <div class="min-w-0 flex-1">
              <RouterLink
                :to="{ name: 'habit-detail', params: { id: item.id } }"
                class="block truncate font-bold text-slate-900 hover:text-brand-600"
              >{{ item.name }}</RouterLink>
              <p class="text-xs text-slate-500">
                {{ frequencyLabel(item) }}
                <template v-if="item.progress.this_week">
                  · {{ item.progress.this_week.done }} dari {{ item.progress.this_week.target }} minggu ini
                </template>
              </p>
              <p class="mt-1 flex flex-wrap gap-x-3 text-xs font-semibold">
                <span v-if="item.progress.current_streak > 0" class="text-orange-600">
                  🔥 {{ streakLabel(item.progress.current_streak, item.progress.streak_unit) }}
                </span>
                <span v-if="item.progress.is_done && !item.progress.is_completed" class="text-brand-600">
                  Target minggu ini tercapai
                </span>
              </p>
            </div>

            <button
              v-if="item.goal_type === 'check'"
              type="button"
              :disabled="busy[item.id]"
              :aria-label="item.progress.is_completed ? 'Batalkan check-in' : 'Tandai selesai'"
              class="grid h-11 w-11 shrink-0 place-items-center rounded-full border-2 text-lg font-bold transition disabled:opacity-50"
              :class="item.progress.is_completed
                ? 'border-brand-500 bg-brand-500 text-white'
                : 'border-slate-300 text-transparent hover:border-brand-500 hover:text-brand-300'"
              @click="toggle(item)"
            >✓</button>
          </div>

          <div v-if="item.goal_type === 'count'" class="mt-4">
            <div class="flex items-center justify-between text-sm">
              <span class="font-semibold text-slate-700">
                {{ item.progress.count }} / {{ item.target_count }} {{ item.unit }}
              </span>
              <span v-if="item.progress.is_completed" class="text-xs font-semibold text-brand-600">Target tercapai</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
              <div class="h-full rounded-full transition-all duration-300" :style="{ width: barWidth(item), backgroundColor: item.color }" />
            </div>
            <div class="mt-3 flex gap-2">
              <button
                type="button"
                :disabled="busy[item.id] || item.progress.count === 0"
                class="h-9 w-9 rounded-lg border border-slate-300 font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-40"
                aria-label="Kurangi"
                @click="change(item, -1)"
              >−</button>
              <button
                type="button"
                :disabled="busy[item.id]"
                class="h-9 flex-1 rounded-lg bg-slate-900 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-50"
                @click="change(item, 1)"
              >+1 {{ item.unit }}</button>
            </div>
          </div>
        </article>
      </section>
    </template>
  </div>
</template>