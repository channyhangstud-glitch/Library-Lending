import { beforeEach, describe, expect, it } from 'vitest'
import { ENTITIES } from '../data/entities.js'
import { createSeed } from '../data/seed.js'
import { isoDay } from './dates.js'
import { clean, dependentsOf, find, newDraft, optionsFor, statusOf, validate } from './records.js'

let db
beforeEach(() => { db = createSeed() })
const loan = (extra) => ({ ...newDraft('loans'), member_id: '1', copy_id: '2', ...extra })
const field = (table, key) => ENTITIES[table].fields.find((f) => f.key === key)
const choices = (table, key, draft = {}) => optionsFor(db, table, field(table, key), draft).map((o) => o.id)

describe('loans', () => {
  it('works out overdue from the due date', () => {
    expect(statusOf('loans', { due_date: isoDay(-1) })).toBe('Overdue')
    expect(statusOf('loans', { due_date: isoDay(0) })).toBe('On loan')
  })
  it('rejects unavailable copies and dates out of order', () => {
    expect(validate(db, 'loans', loan())).toEqual({})
    expect(validate(db, 'loans', loan({ copy_id: '1' }))).toHaveProperty('copy_id')
    expect(validate(db, 'loans', loan({ due_date: isoDay(-1) }))).toHaveProperty('due_date')
    expect(validate(db, 'loans', loan({ due_date: isoDay(0) }))).toHaveProperty('due_date')
  })
  it('will not reopen a returned loan whose copy is out again', () => {
    find(db, 'copies', 2).status = 'On loan'
    expect(validate(db, 'loans', { ...find(db, 'loans', 1039), return_date: '' })).toHaveProperty('copy_id')
  })
  it('offers only active members and available copies', () => {
    expect(choices('loans', 'member_id')).toEqual([1, 2, 3, 5])
    expect(choices('loans', 'copy_id')).toEqual([2, 7, 10])
  })
})

describe('records', () => {
  it('has seed data that passes its own validation', () => {
    for (const table of Object.keys(ENTITIES)) {
      for (const r of db[table]) expect(validate(db, table, r), `${table} ${r.id}`).toEqual({})
    }
  })
  it('finds the records that block a delete', () => {
    expect(dependentsOf(db, 'books', 1)[0].records).toHaveLength(2)
    expect(dependentsOf(db, 'books', 9)).toEqual([])
  })
  it('rejects a duplicate ISBN but lets a book keep its own', () => {
    const book = find(db, 'books', 1)
    expect(validate(db, 'books', book)).toEqual({})
    expect(validate(db, 'books', { ...book, id: undefined })).toHaveProperty('isbn')
  })
  it('offers a member only accounts that no other member uses', () => {
    expect(choices('members', 'user_id')).toEqual([1, 2, 3, 6])
    expect(choices('members', 'user_id', find(db, 'members', 1))).toEqual([1, 2, 3, 4, 6])
  })
  it('needs a password for a new user, but not when editing one', () => {
    const user = { ...newDraft('users'), username: 'new', email: 'n@example.org', role_id: '3' }
    expect(validate(db, 'users', user)).toHaveProperty('password')
    expect(validate(db, 'users', { ...user, password: 'short' })).toHaveProperty('password')
    expect(validate(db, 'users', { ...user, password: 'long enough' })).toEqual({})
    expect(clean('users', { ...find(db, 'users', 1), password: '' })).not.toHaveProperty('password')
  })
})
