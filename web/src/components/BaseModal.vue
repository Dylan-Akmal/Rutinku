<script setup>
import { onBeforeUnmount, onMounted } from 'vue'

const props = defineProps({
  title: { type: String, required: true },
  wide: { type: Boolean, default: false },
})

const emit = defineEmits(['close'])

function onKeydown(event) {
  if (event.key === 'Escape') {
    emit('close')
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/40 p-4 sm:items-center">
      <div class="absolute inset-0" @click="emit('close')" />
      <div
        role="dialog"
        aria-modal="true"
        :aria-label="props.title"
        class="relative w-full rounded-2xl bg-white p-6 shadow-xl"
        :class="props.wide ? 'max-w-2xl' : 'max-w-md'"
      >
        <div class="flex items-start justify-between gap-4">
          <h2 class="text-lg font-bold text-slate-900">{{ props.title }}</h2>
          <button type="button" class="text-2xl leading-none text-slate-400 hover:text-slate-600" aria-label="Tutup" @click="emit('close')">×</button>
        </div>
        <div class="mt-4">
          <slot />
        </div>
      </div>
    </div>
  </Teleport>
</template>