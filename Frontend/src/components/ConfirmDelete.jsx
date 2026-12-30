import { useState } from 'react'
import { ENTITIES } from '../data/entities.js'
import { count, dependentsOf, labelOf } from '../lib/records.js'
import Modal from './Modal.jsx'

export default function ConfirmDelete({ db, table, record, onClose, onDelete }) {
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const { one } = ENTITIES[table]
  const name = labelOf(db, table, record)
  const held = dependentsOf(db, table, record.id).map((d) => count(d.records.length, d.table)).join(' and ')
  const title = held ? `This ${one} can’t be deleted yet` : `Delete this ${one}?`
  let text = `${name} will be removed. This can’t be undone.`
  if (held) text = `${name} is linked to ${held}. Move or delete those first.`
  else if (table === 'loans' && !record.return_date) text = `${name} will be removed, and the copy will show as available. This can’t be undone.`

  const submit = async () => {
    setBusy(true)
    try {
      await onDelete()
    } catch (e) {
      setError(e.message)
      setBusy(false)
    }
  }

  return (
    <Modal label={title} onClose={onClose} className="m-auto w-[calc(100%-32px)] max-w-[460px] rounded-[10px] p-6.5">
      <h2 className="text-[23px] leading-tight font-extrabold">{title}</h2>
      <p className="mt-2.5 text-base text-muted">{text}</p>
      {error && <p role="alert" className="mt-2.5 text-alert-text">{error}</p>}
      <div className="mt-6 flex flex-wrap justify-end gap-2">
        <button type="button" className="btn btn-secondary" onClick={onClose}>{held ? 'Close' : 'Keep it'}</button>
        {!held && <button type="button" className="btn btn-danger px-5" disabled={busy} onClick={submit}>Delete</button>}
      </div>
    </Modal>
  )
}
