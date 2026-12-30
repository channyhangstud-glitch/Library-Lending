const ALERT = 'bg-alert-soft text-alert-text'
const GOOD = 'bg-[#123455] text-[#a9d3ff]'
const QUIET = 'bg-[#3a2c35] text-[#dccfd7]'
const TONES = {
  Overdue: ALERT, Suspended: ALERT, Lost: ALERT,
  Damaged: 'bg-[#453508] text-[#ffdc82]',
  'On loan': 'bg-blush-strong text-[#ffc2e0]',
  Active: GOOD, Available: GOOD,
}

export default function StatusChip({ status }) {
  return (
    <span className={`inline-block rounded px-2 py-0.5 text-sm font-bold whitespace-nowrap ${TONES[status] ?? QUIET}`}>
      {status}
    </span>
  )
}
