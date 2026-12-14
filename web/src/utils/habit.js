// Harus sama dengan Habit::COLORS di backend.
export const COLORS = [
  { value: '#EF4444', label: 'Merah' },
  { value: '#F97316', label: 'Oranye' },
  { value: '#EAB308', label: 'Kuning' },
  { value: '#22C55E', label: 'Hijau' },
  { value: '#14B8A6', label: 'Toska' },
  { value: '#0EA5E9', label: 'Biru langit' },
  { value: '#6366F1', label: 'Nila' },
  { value: '#EC4899', label: 'Merah muda' },
]

export const EMOJIS = ['💧', '🏃', '📖', '🧘', '🌙', '🥗', '💪', '✍️', '🎸', '💻', '🧹', '🙏', '🚶', '🦷', '💊', '🌱']

export const DAYS = [
  { value: 1, label: 'Sen' },
  { value: 2, label: 'Sel' },
  { value: 3, label: 'Rab' },
  { value: 4, label: 'Kam' },
  { value: 5, label: 'Jum' },
  { value: 6, label: 'Sab' },
  { value: 7, label: 'Min' },
]

export const MAX_ACTIVE = 20

export function emptyHabitForm() {
  return {
    name: '',
    emoji: '💧',
    color: '#0EA5E9',
    goal_type: 'check',
    target_count: 8,
    unit: '',
    frequency_type: 'daily',
    days_of_week: [1, 3, 5],
    times_per_week: 3,
    reminder_time: '',
  }
}

export function habitToForm(habit) {
  return {
    name: habit.name,
    emoji: habit.emoji,
    color: habit.color,
    goal_type: habit.goal_type,
    target_count: habit.goal_type === 'count' ? habit.target_count : 8,
    unit: habit.unit ?? '',
    frequency_type: habit.frequency_type,
    days_of_week: habit.days_of_week ?? [1, 3, 5],
    times_per_week: habit.times_per_week ?? 3,
    reminder_time: habit.reminder_time ?? '',
  }
}

/**
 * Hanya field yang relevan dikirim, sisanya diabaikan oleh backend.
 */
export function formToPayload(form) {
  const payload = {
    name: form.name,
    emoji: form.emoji,
    color: form.color,
    goal_type: form.goal_type,
    frequency_type: form.frequency_type,
    reminder_time: form.reminder_time || null,
  }

  if (form.goal_type === 'count') {
    payload.target_count = form.target_count
    payload.unit = form.unit
  }
  if (form.frequency_type === 'weekdays') {
    payload.days_of_week = [...form.days_of_week].sort((a, b) => a - b)
  }
  if (form.frequency_type === 'times_per_week') {
    payload.times_per_week = form.times_per_week
  }

  return payload
}

export function goalLabel(habit) {
  return habit.goal_type === 'count' ? `Target ${habit.target_count} ${habit.unit}` : 'Centang selesai'
}