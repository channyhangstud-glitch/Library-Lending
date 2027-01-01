// Dates are stored as local "YYYY-MM-DD" strings.
const parse = (iso) => new Date(`${iso}T12:00:00`)

export function isoDay(offset = 0) {
  const d = new Date()
  d.setDate(d.getDate() + offset)
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

export const formatDate = (iso) =>
  iso ? parse(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : ''

export const formatWeekday = (iso) =>
  parse(iso).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric' })

export const daysFromToday = (iso) => Math.round((parse(iso) - parse(isoDay())) / 86_400_000)
