import { useState } from 'react'
import { ENTITIES } from '../data/entities.js'
import { statusOf } from '../lib/records.js'
import { columnsFor } from './columns.jsx'
import DueWeek from './DueWeek.jsx'
import { DeleteIcon, EditIcon } from './Icons.jsx'
import PageHeader from './PageHeader.jsx'

const PAGE_SIZE = 8

const compare = (a, b) =>
  typeof a === 'number' && typeof b === 'number' ? a - b : String(a ?? '').localeCompare(String(b ?? ''))

export default function ListPage({ db, table, editable, onOpen, onReturn }) {
  const entity = ENTITIES[table]
  const columns = columnsFor(db, table)
  const [query, setQuery] = useState('')
  const [status, setStatus] = useState('All')
  const [day, setDay] = useState('')
  const [sort, setSort] = useState({ index: -1, dir: 1 })
  const [page, setPage] = useState(0)

  const filter = (next) => {
    setPage(0)
    setStatus(next.status ?? 'All')
    setDay(next.day ?? '')
  }

  const all = db[table]
  const statuses = [...new Set([...all.map((r) => statusOf(table, r)), status === 'All' ? '' : status])].filter(Boolean)
  const q = query.trim().toLowerCase()
  const matches = (r) =>
    (status === 'All' || statusOf(table, r) === status)
    && (!day || (!r.return_date && r.due_date === day))
    && (!q || columns.some((c) => `${c.value(r) ?? ''} ${c.sub?.(r) ?? ''}`.toLowerCase().includes(q)))
  const found = all.filter(matches)
  if (sort.index >= 0) {
    const { value } = columns[sort.index]
    found.sort((a, b) => sort.dir * compare(value(a), value(b)))
  }
  const current = Math.min(page, Math.max(0, Math.ceil(found.length / PAGE_SIZE) - 1))
  const start = current * PAGE_SIZE
  const rows = found.slice(start, start + PAGE_SIZE)
  const [nameColumn, ...rest] = columns

  return (
    <>
      <PageHeader title={entity.title} intro={entity.intro}>
        {editable && <button type="button" className="btn btn-primary px-5" onClick={() => onOpen('new')}>{entity.add}</button>}
      </PageHeader>

      {table === 'loans' && (
        <DueWeek loans={all} status={status} day={day} onStatus={(s) => filter({ status: s })} onDay={(d) => filter({ day: d })} />
      )}

      <div className="flex flex-wrap items-center justify-between gap-3">
        <div role="group" aria-label="Filter by status" className="flex flex-wrap gap-1.5">
          {statuses.length > 0 && ['All', ...statuses].map((s) => {
            const on = s === status && !day
            const n = s === 'All' ? all.length : all.filter((r) => statusOf(table, r) === s).length
            return (
              <button key={s} type="button" aria-pressed={on} onClick={() => filter({ status: s })}
                className={`btn border px-3.5 ${on ? 'border-ink bg-ink text-page' : 'border-line bg-surface hover:bg-blush'}`}>
                {s} {n}
              </button>
            )
          })}
        </div>
        <input id="search" type="search" value={query} onChange={(e) => { setQuery(e.target.value); setPage(0) }}
          aria-label={`Search ${entity.many}`} placeholder={`Search ${entity.many}`} className="field h-11 sm:w-75" />
      </div>

      <div className="overflow-x-auto rounded-lg border border-line">
        <table className="w-full min-w-[760px] border-separate border-spacing-0 text-left [&_tbody_tr:last-child>*]:border-b-0 [&_td]:border-b [&_td]:border-line/60 [&_tbody_th]:border-b [&_tbody_th]:border-line/60">
          <thead className="bg-blush text-sm">
            <tr>
              {columns.map((c, i) => {
                const active = sort.index === i
                return (
                  <th key={c.label} scope="col" aria-sort={active ? (sort.dir > 0 ? 'ascending' : 'descending') : undefined} className="border-b border-line">
                    <button type="button" onClick={() => setSort({ index: i, dir: active ? -sort.dir : 1 })}
                      className="min-h-11 px-3 font-bold whitespace-nowrap -outline-offset-3!">
                      {c.label} <span aria-hidden="true">{active ? (sort.dir > 0 ? '↑' : '↓') : ''}</span>
                    </button>
                  </th>
                )
              })}
              {editable && <th scope="col" className="border-b border-line px-3 text-right font-bold">Actions</th>}
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => {
              const name = nameColumn.value(r)
              return (
                <tr key={r.id} className="hover:bg-blush-light">
                  <th scope="row" className="px-3 py-2 font-normal">
                    <button type="button" onClick={() => onOpen('view', r.id)} className="min-h-11 text-left">
                      <span className="block font-bold text-link hover:underline">{name}</span>
                      {nameColumn.sub && <span className="block text-[13px] text-muted">{nameColumn.sub(r)}</span>}
                    </button>
                  </th>
                  {rest.map((c) => <td key={c.label} className="px-3 py-2">{c.render ? c.render(r) : c.value(r)}</td>)}
                  {editable && <td className="px-3 py-2">
                    <div className="flex justify-end gap-1">
                      {table === 'loans' && !r.return_date && (
                        <button type="button" aria-label={`Return ${name}`} onClick={() => onReturn(r.id)}
                          className="btn border border-link px-3.5 text-link hover:bg-blush">Return</button>
                      )}
                      <button type="button" aria-label={`Edit ${name}`} onClick={() => onOpen('edit', r.id)} className="btn-icon"><EditIcon /></button>
                      <button type="button" aria-label={`Delete ${name}`} onClick={() => onOpen('delete', r.id)} className="btn-icon text-alert-text"><DeleteIcon /></button>
                    </div>
                  </td>}
                </tr>
              )
            })}
          </tbody>
        </table>
        {found.length === 0 && (
          <div className="px-5 py-10 text-center">
            <p className="text-lg font-bold">{all.length ? 'Nothing matches' : `No ${entity.many} yet`}</p>
            {all.length > 0 && (
              <button type="button" className="btn btn-secondary mt-3" onClick={() => { setQuery(''); filter({}) }}>Clear search and filters</button>
            )}
          </div>
        )}
      </div>

      <div className="flex flex-wrap items-center justify-between gap-3 text-muted">
        <span role="status">{found.length ? `${start + 1} to ${start + rows.length} of ${found.length}` : 'No results'}</span>
        {found.length > PAGE_SIZE && (
          <div className="flex gap-1.5">
            <button type="button" className="btn btn-secondary" disabled={current === 0} onClick={() => setPage(current - 1)}>Previous</button>
            <button type="button" className="btn btn-secondary" disabled={start + PAGE_SIZE >= found.length} onClick={() => setPage(current + 1)}>Next</button>
          </div>
        )}
      </div>
    </>
  )
}
