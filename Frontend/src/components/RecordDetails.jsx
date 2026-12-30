import { ENTITIES } from '../data/entities.js'
import { formatDate } from '../lib/dates.js'
import { dependentsOf, find, labelOf, namesOf, statusOf } from '../lib/records.js'
import Drawer, { DrawerFooter } from './Drawer.jsx'
import StatusChip from './StatusChip.jsx'

function display(db, record, f) {
  const v = record[f.key]
  if (f.type === 'multi') return namesOf(db, f.ref, v)
  if (f.type === 'ref') return labelOf(db, f.ref, find(db, f.ref, v))
  return f.type === 'date' ? formatDate(v) : v
}

export default function RecordDetails({ db, table, record, editable, onClose, onEdit }) {
  const entity = ENTITIES[table]
  return (
    <Drawer title={labelOf(db, table, record)} subtitle={`${entity.one[0].toUpperCase()}${entity.one.slice(1)} ${record.id}`} onClose={onClose}>
      <div className="min-h-0 flex-1 overflow-y-auto px-6 py-5">
        <dl className="grid grid-cols-[140px_minmax(0,1fr)] gap-x-4 gap-y-3">
          {entity.fields.filter((f) => f.type !== 'password').map((f) => (
            <div key={f.key} className="contents">
              <dt className="text-muted">{f.label}</dt>
              <dd className="font-semibold wrap-anywhere">{display(db, record, f) || 'Not set'}</dd>
            </div>
          ))}
        </dl>
        {dependentsOf(db, table, record.id).map(({ table: other, records }) => (
          <section key={other}>
            <h3 className="mt-7 mb-1.5 text-[17px] font-bold">{ENTITIES[other].title}</h3>
            <ul className="divide-y divide-line/60 border-t border-line/60">
              {records.map((r) => {
                const status = statusOf(other, r)
                return (
                  <li key={r.id} className="flex items-center justify-between gap-4 py-2.5">
                    {labelOf(db, other, r)}
                    {status && <StatusChip status={status} />}
                  </li>
                )
              })}
            </ul>
          </section>
        ))}
      </div>
      <DrawerFooter>
        <button type="button" className="btn btn-secondary" onClick={onClose}>Close</button>
        {editable && <button type="button" className="btn btn-primary px-5" onClick={onEdit}>Edit</button>}
      </DrawerFooter>
    </Drawer>
  )
}
