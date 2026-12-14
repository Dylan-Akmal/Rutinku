<script setup>
import { computed, onMounted, ref } from 'vue'
import BaseModal from './BaseModal.vue'
import api, { errorMessage, fieldErrors } from '@/lib/api'

const props = defineProps({
  // 'create': buat lingkaran, 'rename': ubah nama, 'join': gabung lewat kode undangan.
  mode: { type: String, required: true },
  circle: { type: Object, default: null },
})

const emit = defineEmits(['close', 'saved'])

const isJoin = computed(() => props.mode === 'join')
const value = ref(props.mode === 'rename' ? props.circle.name : '')
const error = ref('')
const saving = ref(false)
const input = ref(null)

onMounted(() => input.value?.focus())

const text = computed(() => ({
  create: { title: 'Buat lingkaran', label: 'Nama lingkaran', button: 'Buat lingkaran' },
  rename: { title: 'Ubah nama lingkaran', label: 'Nama lingkaran', button: 'Simpan' },
  join: { title: 'Gabung lingkaran', label: 'Kode undangan', button: 'Gabung' },
}[props.mode]))

function onInput(event) {
  // Kode undangan selalu huruf besar, sama seperti yang dibagikan pemilik.
  value.value = isJoin.value ? event.target.value.toUpperCase().replace(/\s/g, '') : event.target.value
}

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const request = {
      create: () => api.post('/circles', { name: value.value }),
      rename: () => api.put(`/circles/${props.circle.id}`, { name: value.value }),
      join: () => api.post('/circles/join', { invite_code: value.value }),
    }[props.mode]
    const { data } = await request()
    emit('saved', data)
  } catch (e) {
    const errors = fieldErrors(e)
    error.value = errors.name ?? errors.invite_code ?? errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal :title="text.title" @close="emit('close')">
    <form @submit.prevent="submit">
      <label for="circle-input" class="text-sm font-semibold text-slate-700">{{ text.label }}</label>
      <input
        id="circle-input"
        ref="input"
        :value="value"
        type="text"
        :maxlength="isJoin ? 8 : 50"
        :placeholder="isJoin ? 'K7MPQ2XR' : 'Contoh: Teman Kos'"
        autocomplete="off"
        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100"
        :class="isJoin ? 'font-mono text-lg tracking-[0.3em]' : 'text-sm'"
        @input="onInput"
      />
      <p v-if="error" class="mt-1 text-xs text-red-600">{{ error }}</p>
      <p v-else-if="isJoin" class="mt-1 text-xs text-slate-500">Minta kode 8 karakter dari pemilik lingkaran.</p>

      <div class="mt-6 flex justify-end gap-2">
        <button type="button" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100" @click="emit('close')">Batal</button>
        <button
          type="submit"
          :disabled="saving || value.trim() === ''"
          class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-60"
        >{{ saving ? 'Memproses...' : text.button }}</button>
      </div>
    </form>
  </BaseModal>
</template>