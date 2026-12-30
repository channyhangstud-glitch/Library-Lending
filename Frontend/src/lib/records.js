// Pure functions over the loaded records. No React and no API calls in here, so it is easy to test.
import { DEPENDENTS, ENTITIES } from '../data/entities.js'
import { daysFromToday, isoDay } from './dates.js'

export const find = (db, table, id) => db[table].find((r) => r.id === Number(id))

export function labelOf(db, table, record) {
  if (!record) return ''
  if (table === 'copies') return `${labelOf(db, 'books', find(db, 'books', record.book_id))}, ${record.barcode}`
  if (table === 'loans') return `${loanTitle(db, record)} to ${labelOf(db, 'members', find(db, 'members', record.member_id))}`
  return record.title || record.full_name || record.publisher_name || record.category_name
    || record.username || record.role_name || record.description || record.permission_key || ''
}

export const loanTitle = (db, loan) =>
  labelOf(db, 'books', find(db, 'books', find(db, 'copies', loan.copy_id)?.book_id))

export const namesOf = (db, table, ids = []) => ids.map((id) => labelOf(db, table, find(db, table, id))).join(', ')

export function statusOf(table, record) {
  if (table === 'loans') {
    if (record.return_date) return 'Returned'
    return daysFromToday(record.due_date) < 0 ? 'Overdue' : 'On loan'
  }
  if (table === 'users') return record.is_active === 'Yes' ? 'Active' : 'Inactive'
  return record.status ?? ''
}

export const count = (n, table) => `${n} ${n === 1 ? ENTITIES[table].one : ENTITIES[table].many}`

/** Records in other tables that point at this one: [{ table, records }] */
export const dependentsOf = (db, table, id) =>
  (DEPENDENTS[table] ?? [])
    .map(([other, key]) => ({
      table: other,
      records: db[other].filter((r) => (Array.isArray(r[key]) ? r[key].includes(id) : r[key] === id)),
    }))
    .filter((d) => d.records.length)

const openLoanFor = (db, copyId) => db.loans.find((l) => l.copy_id === copyId && !l.return_date)

/** Choices for a select or multi-select, limited to what makes sense for the record. */
export function optionsFor(db, table, field, draft) {
  if (field.options) {
    if (table === 'copies' && field.key === 'status') {
      return draft.id && openLoanFor(db, draft.id) ? ['On loan'] : field.options.filter((o) => o !== 'On loan')
    }
    return field.options
  }
  let records = db[field.ref]
  if (field.key === 'copy_id') records = records.filter((c) => c.status === 'Available' || c.id === Number(draft.copy_id))
  if (field.key === 'member_id') records = records.filter((m) => m.status === 'Active' || m.id === Number(draft.member_id))
  if (table === 'members' && field.key === 'user_id') {
    const taken = new Set(db.members.filter((m) => m.id !== draft.id).map((m) => m.user_id))
    records = records.filter((u) => !taken.has(u.id))
  }
  return records.map((r) => ({ id: r.id, label: labelOf(db, field.ref, r) }))
}

/** The fields a person fills in, for a new record or for editing one. */
export const fieldsFor = (table, record) =>
  ENTITIES[table].fields.filter((f) => !f.auto && (record || !f.editOnly))

export function newDraft(table) {
  const draft = {}
  for (const f of ENTITIES[table].fields) draft[f.key] = f.type === 'multi' ? [] : (f.options?.[0] ?? '')
  if (table === 'loans') Object.assign(draft, { issue_date: isoDay(), due_date: isoDay(14) })
  return draft
}

const isBlank = (v) => (Array.isArray(v) ? v.length === 0 : String(v ?? '').trim() === '')

/** Trims text, turns ids and years into numbers, and drops an empty password. */
export function clean(table, draft) {
  const record = { ...draft }
  for (const f of ENTITIES[table].fields) {
    const v = record[f.key]
    if (f.type === 'password') {
      if (!v) delete record[f.key]
    }
    else if (f.type === 'ref' || f.type === 'number') record[f.key] = isBlank(v) ? '' : Number(v)
    else if (typeof v === 'string') record[f.key] = v.trim()
  }
  return record
}

export function validate(db, table, draft) {
  const errors = {}
  const record = clean(table, draft)
  for (const f of fieldsFor(table, record.id)) {
    const v = record[f.key]
    if (isBlank(v)) {
      if (f.required) errors[f.key] = f.ref ? 'Choose one to continue' : 'Fill this in to continue'
    } else if (f.type === 'email' && !/^\S+@\S+\.\S+$/.test(v)) {
      errors[f.key] = 'Enter a full email address'
    } else if (f.type === 'password' && v.length < 8) {
      errors[f.key] = 'Use at least 8 characters'
    } else if (f.unique && db[table].some((r) => r.id !== record.id && r[f.key].toLowerCase() === v.toLowerCase())) {
      errors[f.key] = `Already used by another ${ENTITIES[table].one}`
    }
  }
  if (table === 'users' && !record.id && !record.password) errors.password = 'Fill this in to continue'
  if (table === 'loans') {
    const { issue_date, due_date, return_date, copy_id } = record
    if (issue_date && due_date && due_date <= issue_date) errors.due_date = 'Must be after the issue date'
    if (issue_date && return_date && return_date < issue_date) errors.return_date = 'Must be on or after the issue date'
    const before = record.id && find(db, 'loans', record.id)
    const alreadyHeld = before && !before.return_date && before.copy_id === copy_id
    if (copy_id && !return_date && !alreadyHeld && find(db, 'copies', copy_id)?.status !== 'Available') {
      errors.copy_id = 'This copy isn’t available'
    }
  }
  return errors
}
