<script setup>
import { computed, reactive, ref } from 'vue'
import BaseModal from './BaseModal.vue'
import api, { errorMessage, fieldErrors } from '@/lib/api'
import { COLORS, DAYS, EMOJIS, emptyHabitForm, formToPayload, habitToForm } from '@/utils/habit'
import { tint } from '@/utils/format'

const props = defineProps({
  // Kosong berarti tambah kebiasaan baru.
  habit: { type: Object, default: null },
})

const emit = defineEmits(['close', 'saved'])

const isEdit = computed(() => props.habit !== null)
const form = reactive(props.habit ? habitToForm(props.habit) : emptyHabitForm())
const errors = ref({})
const message = ref('')
const saving = ref(false)

const daysError = computed(() => errors.value.days_of_week
  ?? Object.entries(errors.value).find(([key]) => key.startsWith('days_of_week.'))?.[1])

function toggleDay(day) {
  const index = form.days_of_week.indexOf(day)
  if (index === -1) {
    form.days_of_week.push(day)
  } else {
    form.days_of_week.splice(index, 1)
  }
}

async function submit() {
  saving.value = true
  errors.value = {}
  message.value = ''

  try {
    const payload = formToPayload(form)
    const { data } = isEdit.value
      ? await api.put(`/habits/${props.habit.id}`, payload)
      : await api.post('/habits', payload)
    emit('saved', data)
  } catch (error) {
    errors.value = fieldErrors(error)
    if (Object.keys(errors.value).length === 0) {
      message.value = errorMessage(error)
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal :title="isEdit ? 'Ubah kebiasaan' : 'Tambah kebiasaan'" wide @close="emit('close')">
    <div v-if="message" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ message }}</div>

    <form class="space-y-5" @submit.prevent="submit">
      <div class="flex items-center gap-4 rounded-xl bg-slate-50 p-4">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl text-2xl" :style="{ backgroundColor: tint(form.color) }">
          {{ form.emoji || '❔' }}
        </span>
        <div class="min-w-0 flex-1">
          <label for="habit-name" class="text-sm font-semibold text-slate-700">Nama kebiasaan</label>
          <input id="habit-name" v-model="form.name" type="text" maxlength="60" placeholder="Misalnya: Minum air" class="input" />
          <p v-if="errors.name" class="error">{{ errors.name }}</p>
        </div>
      </div>

      <div>
        <p class="text-sm font-semibold text-slate-700">Emoji</p>
        <div class="mt-2 flex flex-wrap gap-2">
          <button
            v-for="emoji in EMOJIS"
            :key="emoji"
            type="button"
            class="grid h-10 w-10 place-items-center rounded-lg border text-xl transition"
            :class="form.emoji === emoji ? 'border-brand-500 bg-brand-50' : 'border-slate-200 hover:bg-slate-50'"
            @click="form.emoji = emoji"
          >{{ emoji }}</button>
          <input v-model="form.emoji" type="text" maxlength="16" aria-label="Emoji lain" class="h-10 w-20 rounded-lg border border-slate-200 px-2 text-center text-xl" />
        </div>
        <p v-if="errors.emoji" class="error">{{ errors.emoji }}</p>
      </div>

      <div>
        <p class="text-sm font-semibold text-slate-700">Warna</p>
        <div class="mt-2 flex flex-wrap gap-2">
          <button
            v-for="color in COLORS"
            :key="color.value"
            type="button"
            :aria-label="color.label"
            :title="color.label"
            class="h-9 w-9 rounded-full ring-offset-2 transition"
            :class="form.color === color.value ? 'ring-2 ring-slate-800' : ''"
            :style="{ backgroundColor: color.value }"
            @click="form.color = color.value"
          />
        </div>
        <p v-if="errors.color" class="error">{{ errors.color }}</p>
      </div>

      <div>
        <p class="text-sm font-semibold text-slate-700">Jenis</p>
        <div class="mt-2 grid grid-cols-2 gap-2">
          <button type="button" class="choice" :class="{ 'choice-active': form.goal_type === 'check' }" @click="form.goal_type = 'check'">
            <span class="font-semibold">Centang</span>
            <span class="block text-xs text-slate-500">Selesai atau belum</span>
          </button>
          <button type="button" class="choice" :class="{ 'choice-active': form.goal_type === 'count' }" @click="form.goal_type = 'count'">
            <span class="font-semibold">Hitungan</span>
            <span class="block text-xs text-slate-500">Ada target angka harian</span>
          </button>
        </div>
        <div v-if="form.goal_type === 'count'" class="mt-3 grid grid-cols-2 gap-3">
          <div>
            <label for="habit-target" class="text-xs font-semibold text-slate-600">Target per hari</label>
            <input id="habit-target" v-model.number="form.target_count" type="number" min="2" max="999" class="input" />
            <p v-if="errors.target_count" class="error">{{ errors.target_count }}</p>
          </div>
          <div>
            <label for="habit-unit" class="text-xs font-semibold text-slate-600">Satuan</label>
            <input id="habit-unit" v-model="form.unit" type="text" maxlength="20" placeholder="gelas, halaman, menit" class="input" />
            <p v-if="errors.unit" class="error">{{ errors.unit }}</p>
          </div>
        </div>
      </div>

      <div>
        <p class="text-sm font-semibold text-slate-700">Frekuensi</p>
        <div class="mt-2 grid grid-cols-3 gap-2">
          <button type="button" class="choice" :class="{ 'choice-active': form.frequency_type === 'daily' }" @click="form.frequency_type = 'daily'">
            <span class="font-semibold">Setiap hari</span>
          </button>
          <button type="button" class="choice" :class="{ 'choice-active': form.frequency_type === 'weekdays' }" @click="form.frequency_type = 'weekdays'">
            <span class="font-semibold">Hari tertentu</span>
          </button>
          <button type="button" class="choice" :class="{ 'choice-active': form.frequency_type === 'times_per_week' }" @click="form.frequency_type = 'times_per_week'">
            <span class="font-semibold">Per minggu</span>
          </button>
        </div>

        <div v-if="form.frequency_type === 'weekdays'" class="mt-3 flex flex-wrap gap-2">
          <button
            v-for="day in DAYS"
            :key="day.value"
            type="button"
            class="h-10 w-12 rounded-lg border text-sm font-semibold transition"
            :class="form.days_of_week.includes(day.value) ? 'border-brand-500 bg-brand-500 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
            @click="toggleDay(day.value)"
          >{{ day.label }}</button>
        </div>
        <p v-if="form.frequency_type === 'weekdays' && daysError" class="error">{{ daysError }}</p>

        <div v-if="form.frequency_type === 'times_per_week'" class="mt-3 flex items-center gap-3">
          <input id="habit-times" v-model.number="form.times_per_week" type="number" min="1" max="6" class="input mt-0! w-20" />
          <label for="habit-times" class="text-sm text-slate-600">kali dalam seminggu, hari bebas</label>
        </div>
        <p v-if="errors.times_per_week" class="error">{{ errors.times_per_week }}</p>
      </div>

      <div>
        <label for="habit-reminder" class="text-sm font-semibold text-slate-700">Jam pengingat <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="habit-reminder" v-model="form.reminder_time" type="time" class="input max-w-40" />
        <p class="mt-1 text-xs text-slate-500">Pengingat muncul sebagai notifikasi di aplikasi mobile.</p>
        <p v-if="errors.reminder_time" class="error">{{ errors.reminder_time }}</p>
      </div>

      <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
        <button type="button" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100" @click="emit('close')">Batal</button>
        <button type="submit" :disabled="saving" class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60">
          {{ saving ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Tambah kebiasaan' }}
        </button>
      </div>
    </form>
  </BaseModal>
</template>

<style scoped>
@reference "../style.css";

.input {
  @apply mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100;
}

.error {
  @apply mt-1 text-xs text-red-600;
}

.choice {
  @apply rounded-xl border border-slate-200 px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-slate-50;
}

.choice-active {
  @apply border-brand-500 bg-brand-50 text-brand-700 hover:bg-brand-50;
}
</style>