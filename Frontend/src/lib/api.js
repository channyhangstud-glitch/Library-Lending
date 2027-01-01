// Talks to the Laravel API, and translates between its records and the app's.
import { ENTITIES } from '../data/entities.js'
import { clean } from './records.js'

const BASE = '/api/v1'
const TOKEN_KEY = 'library-lending:token'

export const session = {
  get token() { return localStorage.getItem(TOKEN_KEY) },
  set token(value) {
    if (value) localStorage.setItem(TOKEN_KEY, value)
    else localStorage.removeItem(TOKEN_KEY)
  },
  onExpired: () => {},
}

/** fields holds one message per form field when the backend rejects a form. */
export class ApiError extends Error {
  constructor(message, status, fields = null) {
    super(message)
    this.status = status
    this.fields = fields
  }
}

const OFFLINE = 'Can’t reach the backend. Check that it is running, then try again.'

export async function request(method, path, body) {
  const headers = { Accept: 'application/json' }
  if (session.token) headers.Authorization = `Bearer ${session.token}`
  if (body) headers['Content-Type'] = 'application/json'

  let response
  try {
    response = await fetch(BASE + path, { method, headers, body: body && JSON.stringify(body) })
  } catch {
    throw new ApiError(OFFLINE, 0)
  }
  if (response.status === 204) return null
  const json = await response.json().catch(() => null)
  if (response.ok && json) return json

  if (response.status === 401 && session.token) {
    session.token = null
    session.onExpired()
    throw new ApiError('Your sign-in has ended. Sign in again.', 401)
  }
  if (response.status === 403) throw new ApiError('Your role doesn’t allow this.', 403)
  if (response.status === 422 && json?.errors) {
    const fields = {}
    for (const [key, messages] of Object.entries(json.errors)) {
      const name = key.split('.')[0]
      fields[name === 'permissions' ? 'perms' : name] ??= messages[0]
    }
    throw new ApiError(json.message, 422, fields)
  }
  // Without a JSON answer the dev server's proxy found no backend.
  throw new ApiError(json ? (response.status < 500 && json.message) || 'Something went wrong in the backend.' : OFFLINE, response.status)
}

const PATHS = { copies: 'book-copies' }
const pathOf = (table, id) => `/${PATHS[table] ?? table}${id ? `/${id}` : ''}`
const ids = (list) => (list ?? []).map((r) => r.id)

/** API record to app record: empty values become '', related lists become ids. */
export function fromApi(table, data) {
  const record = Object.fromEntries(Object.entries(data).map(([k, v]) => [k, v ?? '']))
  if (table === 'books') return { ...record, authors: ids(data.authors), categories: ids(data.categories) }
  if (table === 'roles') return { ...record, perms: ids(data.permissions) }
  if (table === 'users') return { ...record, is_active: data.is_active ? 'Yes' : 'No' }
  if (table === 'copies' && data.status === 'On Loan') return { ...record, status: 'On loan' }
  return record
}

/** Form draft to API body: only the fields a person can fill in. */
export function toApi(table, draft) {
  const record = clean(table, draft)
  const body = {}
  for (const f of ENTITIES[table].fields) {
    if (f.auto || f.key === 'perms' || !(f.key in record)) continue
    body[f.key] = record[f.key] === '' ? null : record[f.key]
  }
  if (table === 'users') body.is_active = record.is_active === 'Yes'
  if (table === 'copies' && record.status === 'On loan') body.status = 'On Loan'
  return body
}

export async function loadTable(table) {
  const rows = []
  for (let page = 1, last = 1; page <= last; page += 1) {
    const { data, meta } = await request('GET', `${pathOf(table)}?per_page=100&page=${page}`)
    rows.push(...data)
    last = meta?.last_page ?? 1
  }
  return rows.map((r) => fromApi(table, r))
}

export const setPermissions = (roleId, perms) =>
  request('POST', `/roles/${roleId}/permissions`, { permissions: perms })

/** Creates the record, or updates it when `before` is given. */
export async function save(table, draft, before) {
  const { data } = await request(before ? 'PATCH' : 'POST', pathOf(table, before?.id), toApi(table, draft))
  if (table === 'roles' && String(draft.perms) !== String(before?.perms ?? [])) await setPermissions(data.id, draft.perms)
  return fromApi(table, data)
}

export const remove = (table, id) => request('DELETE', pathOf(table, id))
export const returnLoan = (id) => request('POST', `/loans/${id}/return`)

export const me = async () => (await request('GET', '/me')).data

export async function signIn(email, password) {
  session.token = null
  session.token = (await request('POST', '/login', { email, password })).token
  return me()
}

/** Makes a Member account and signs in to it. */
export async function register(account) {
  session.token = null
  session.token = (await request('POST', '/register', account)).token
  return me()
}

export async function signOut() {
  try {
    await request('POST', '/logout')
  } finally {
    session.token = null
  }
}
