<script setup>
import { computed } from 'vue'
import { formatShortDate, monthShort, parseDate } from '@/utils/format'

const props = defineProps({
  // Isi 'days' dari GET /habits/{id}/heatmap: [{ date, count, status }]
  days: { type: Array, required: true },
  color: { type: String, required: true },
  targetCount: { type: Number, default: 1 },
  unit: { type: String, default: null },
})

const STATUS_LABELS = {
  done: 'selesai',
  partial: 'belum mencapai target',
  missed: 'terlewat',
  rest: 'tidak terjadwal',
  pending: 'hari ini, belum selesai',
  future: 'belum tiba',
  before_start: 'sebelum kebiasaan dimulai',
}

// Kolom per minggu (Senin di baris pertama), seperti grafik kontribusi GitHub.
const weeks = computed(() => {
  if (props.days.length === 0) {
    return []
  }

  const firstDay = parseDate(props.days[0].date)
  const offset = (firstDay.getDay() + 6) % 7 // Senin = 0
  const cells = [...Array(offset).fill(null), ...props.days]

  const result = []
  for (let i = 0; i < cells.length; i += 7) {
    result.push(cells.slice(i, i + 7))
  }
  return result
})

// Label bulan diletakkan di kolom minggu yang memuat tanggal 1.
const monthLabels = computed(() => weeks.value.map((week) => {
  const first = week.find((day) => day && day.date.endsWith('-01'))
  return first ? monthShort(parseDate(first.date).getMonth()) : ''
}))

function cellStyle(day) {
  if (!day) {
    return { backgroundColor: 'transparent' }
  }
  switch (day.status) {
    case 'done':
      return { backgroundColor: props.color }
    case 'partial':
      return { backgroundColor: `${props.color}66` }
    case 'missed':
      return { backgroundColor: '#fecaca' }
    case 'pending':
      return { backgroundColor: '#ffffff', boxShadow: `inset 0 0 0 1.5px ${props.color}` }
    case 'rest':
      return { backgroundColor: '#e2e8f0' }
    default:
      return { backgroundColor: '#f1f5f9' }
  }
}

function cellTitle(day) {
  if (!day) {
    return ''
  }
  const amount = props.unit && day.count > 0 ? `, ${day.count} ${props.unit}` : ''
  return `${formatShortDate(day.date)}: ${STATUS_LABELS[day.status] ?? day.status}${amount}`
}

const legend = computed(() => [
  { label: 'Selesai', style: cellStyle({ status: 'done' }) },
  ...(props.targetCount > 1 ? [{ label: 'Sebagian', style: cellStyle({ status: 'partial' }) }] : []),
  { label: 'Terlewat', style: cellStyle({ status: 'missed' }) },
  { label: 'Tidak terjadwal', style: cellStyle({ status: 'rest' }) },
])
</script>

<template>
  <div>
    <div class="overflow-x-auto pb-2">
      <div class="inline-flex gap-1.5">
        <div class="mt-5 grid grid-rows-7 gap-[3px] pr-1 text-[10px] leading-3 text-slate-400">
          <span>Sen</span><span /><span>Rab</span><span /><span>Jum</span><span /><span>Min</span>
        </div>
        <div>
          <div class="mb-1 flex h-4 gap-[3px] text-[10px] text-slate-400">
            <span v-for="(label, index) in monthLabels" :key="index" class="w-3 overflow-visible whitespace-nowrap">{{ label }}</span>
          </div>
          <div class="flex gap-[3px]">
            <div v-for="(week, weekIndex) in weeks" :key="weekIndex" class="grid grid-rows-7 gap-[3px]">
              <span
                v-for="(day, dayIndex) in week"
                :key="dayIndex"
                class="h-3 w-3 rounded-[3px]"
                :style="cellStyle(day)"
                :title="cellTitle(day)"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500">
      <span v-for="item in legend" :key="item.label" class="flex items-center gap-1.5">
        <span class="h-3 w-3 rounded-[3px]" :style="item.style" />
        {{ item.label }}
      </span>
    </div>
  </div>
</template>