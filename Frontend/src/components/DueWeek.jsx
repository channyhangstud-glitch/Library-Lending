import { formatWeekday, isoDay } from '../lib/dates.js'
import { statusOf } from '../lib/records.js'

const WEEK = [0, 1, 2, 3, 4, 5, 6]

/** Overdue count plus loans due on each of the next seven days. Each tile filters the list. */
export default function DueWeek({ loans, status, day, onStatus, onDay }) {
  const overdue = loans.filter((l) => statusOf('loans', l) === 'Overdue').length
  const overdueOn = status === 'Overdue' && !day
  const tile = 'flex flex-col gap-1.5 rounded-md border-2 p-3 text-left'
  return (
    <div role="group" aria-label="Loans due by day" className="grid grid-cols-4 gap-1.5 lg:grid-cols-8">
      <button type="button" aria-pressed={overdueOn} onClick={() => onStatus(overdueOn ? 'All' : 'Overdue')}
        className={`${tile} bg-alert text-white ${overdueOn ? 'border-ink' : 'border-alert'}`}>
        <span className="text-sm font-semibold">Overdue</span>
        <span className="text-[38px] leading-none font-extrabold">{overdue}</span>
        <span className="text-[13px]">chase now</span>
      </button>
      {WEEK.map((offset) => {
        const date = isoDay(offset)
        const due = loans.filter((l) => !l.return_date && l.due_date === date).length
        const on = day === date
        return (
          <button key={date} type="button" aria-pressed={on} onClick={() => onDay(on ? '' : date)}
            className={`${tile} ${due ? 'bg-blush-strong text-ink' : 'bg-surface text-muted'} ${on ? 'border-link' : 'border-transparent'}`}>
            <span className="text-sm font-semibold">{offset ? formatWeekday(date) : 'Today'}</span>
            <span className="text-[38px] leading-none font-extrabold">{due}</span>
            <span className="text-[13px]">due</span>
          </button>
        )
      })}
    </div>
  )
}
