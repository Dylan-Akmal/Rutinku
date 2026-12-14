<script setup>
import BaseModal from './BaseModal.vue'

const props = defineProps({
  title: { type: String, required: true },
  message: { type: String, required: true },
  confirmLabel: { type: String, default: 'Ya, lanjutkan' },
  danger: { type: Boolean, default: false },
  busy: { type: Boolean, default: false },
})

const emit = defineEmits(['confirm', 'close'])
</script>

<template>
  <BaseModal :title="props.title" @close="emit('close')">
    <p class="text-sm text-slate-600">{{ props.message }}</p>
    <div class="mt-6 flex justify-end gap-2">
      <button type="button" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100" @click="emit('close')">
        Batal
      </button>
      <button
        type="button"
        :disabled="props.busy"
        class="rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
        :class="props.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-brand-500 hover:bg-brand-600'"
        @click="emit('confirm')"
      >
        {{ props.busy ? 'Memproses...' : props.confirmLabel }}
      </button>
    </div>
  </BaseModal>
</template>