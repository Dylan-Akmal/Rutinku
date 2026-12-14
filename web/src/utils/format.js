const DAY_NAMES = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']

/**
 * Tanggal 'YYYY-MM-DD' dibaca sebagai tanggal lokal, bukan UTC, agar tidak mundur sehari.
 */
export function parseDate(value) {
  const [year, month, day] = value.split('-').map(Number)
  return new Date(year, month - 1, day)
}

export function formatLongDate(value) {
  return new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(parseDate(value))
}

export function frequencyLabel(habit) {
  if (habit.frequency_type === 'daily') {
    return 'Setiap hari'
  }
  if (habit.frequency_type === 'weekdays') {
    return (habit.days_of_week ?? []).map((day) => DAY_NAMES[day - 1]).join(', ')
  }
  return `${habit.times_per_week}× seminggu`
}

export function streakLabel(count, unit) {
  return `${count} ${unit === 'week' ? 'minggu' : 'hari'}`
}

/**
 * Warna kebiasaan dengan transparansi, untuk latar ikon.
 */
export function tint(hex, alpha = '1F') {
  return `${hex}${alpha}`
}

const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']

export function monthShort(monthIndex) {
  return MONTHS_SHORT[monthIndex]
}

export function formatShortDate(value) {
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(parseDate(value))
}