import { useState } from 'react'
import { ENTITIES } from '../data/entities.js'
import { fieldsFor, labelOf, newDraft, optionsFor, validate } from '../lib/records.js'
import Drawer, { DrawerFooter } from './Drawer.jsx'

function Control({ field, value, options, error, onChange }) {
  const id = `field-${field.key}`
  const note = error || field.hint
  const common = {
    id, value: value ?? '', onChange: (e) => onChange(e.target.value),
    'aria-invalid': error ? true : undefined, 'aria-describedby': note ? `${id}-note` : undefined,
  }
  const label = <>{field.label}{!field.required && <span className="font-normal text-muted"> (optional)</span>}</>
  let control
  if (field.type === 'multi') {
    control = (
      <div id={id} tabIndex={-1} role="group" aria-labelledby={`${id}-label`} aria-describedby={common['aria-describedby']} className="flex flex-wrap gap-1.5">
        {options.map((o) => {
          const on = value.includes(o.id)
          return (
            <button key={o.id} type="button" aria-pressed={on}
              onClick={() => onChange(on ? value.filter((x) => x !== o.id) : [...value, o.id])}
              className={`btn border px-3 ${on ? 'border-ink bg-ink text-page' : 'border-line bg-surface hover:bg-blush'}`}>
              {o.label}
            </button>
          )
        })}
      </div>
    )
  } else if (field.type === 'ref') {
    control = (
      <select {...common} className="field h-11.5">
        <option value="">{field.required ? 'Choose…' : 'None'}</option>
        {options.map((o) => <option key={o.id} value={o.id}>{o.label}</option>)}
      </select>
    )
  } else if (field.type === 'select') {
    control = <select {...common} className="field h-11.5">{options.map((o) => <option key={o}>{o}</option>)}</select>
  } else if (field.type === 'area') {
    control = <textarea {...common} rows={4} className="field py-2.5" />
  } else {
    control = <input {...common} type={field.type} autoComplete={field.type === 'password' ? 'new-password' : 'off'} className="field h-11.5" />
  }
  return (
    <div className={`flex flex-col gap-1.5 ${field.full ? 'col-span-full' : ''}`}>
      {field.type === 'multi'
        ? <span id={`${id}-label`} className="font-semibold">{label}</span>
        : <label htmlFor={id} className="font-semibold">{label}</label>}
      {control}
      {note && <span id={`${id}-note`} className={`text-sm ${error ? 'text-alert-text' : 'text-muted'}`}>{note}</span>}
    </div>
  )
}

export default function RecordForm({ db, table, record, onClose, onSave }) {
  const entity = ENTITIES[table]
  const [draft, setDraft] = useState(() => (record ? { ...record } : newDraft(table)))
  const [errors, setErrors] = useState({})
  const [failure, setFailure] = useState('')
  const [saving, setSaving] = useState(false)
  const fields = fieldsFor(table, record)

  const change = (key, value) => {
    setDraft((d) => ({ ...d, [key]: value }))
    setErrors((e) => ({ ...e, [key]: undefined }))
  }
  /** Marks the fields with a problem and moves to the first. False when no field on this form has one. */
  const show = (found) => {
    setErrors(found)
    const first = fields.find((f) => found[f.key])
    if (first) document.getElementById(`field-${first.key}`)?.focus()
    return Boolean(first)
  }
  const submit = async (e) => {
    e.preventDefault()
    setFailure('')
    if (show(validate(db, table, draft))) return
    setSaving(true)
    try {
      await onSave(draft)
    } catch (err) {
      if (!show(err.fields ?? {})) setFailure(err.message)
      setSaving(false)
    }
  }

  return (
    <Drawer title={record ? `Edit ${entity.one}` : entity.add} subtitle={record ? labelOf(db, table, record) : `Saved to ${entity.title.toLowerCase()}`} onClose={onClose}>
      <form noValidate onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
        <div className="min-h-0 flex-1 overflow-y-auto px-6 py-5">
          <div className="grid grid-cols-1 items-start gap-x-3.5 gap-y-4.5 sm:grid-cols-2">
            {fields.map((f) => (
              <Control key={f.key} field={f} value={draft[f.key]} error={errors[f.key]}
                options={f.ref || f.options ? optionsFor(db, table, f, draft) : null} onChange={(v) => change(f.key, v)} />
            ))}
          </div>
          {failure && <p role="alert" className="mt-4.5 text-alert-text">{failure}</p>}
        </div>
        <DrawerFooter>
          <button type="button" className="btn btn-secondary" onClick={onClose}>Cancel</button>
          <button type="submit" disabled={saving} className="btn btn-primary px-5">{record ? 'Save changes' : entity.add}</button>
        </DrawerFooter>
      </form>
    </Drawer>
  )
}
