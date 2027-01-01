import { beforeEach, describe, expect, it, vi } from 'vitest'
import { canManage, canView } from './access.js'
import { fromApi, loadTable, register, request, save, session, toApi } from './api.js'

const answer = (status, json) => ({ ok: status < 400, status, json: async () => { if (json === undefined) throw new Error('no body'); return json } })
const sent = (i) => { const [url, o] = fetch.mock.calls[i]; return [o.method, url, o.body && JSON.parse(o.body)] }

beforeEach(() => {
  const store = {}
  vi.stubGlobal('localStorage', { getItem: (k) => store[k] ?? null, setItem: (k, v) => { store[k] = v }, removeItem: (k) => { delete store[k] } })
  vi.stubGlobal('fetch', vi.fn())
})

describe('translating records', () => {
  it('turns API records into the shape the screens use', () => {
    expect(fromApi('books', { id: 1, publication_year: null, authors: [{ id: 4 }], categories: [] }))
      .toEqual({ id: 1, publication_year: '', authors: [4], categories: [] })
    expect(fromApi('copies', { id: 1, status: 'On Loan' }).status).toBe('On loan')
    expect(fromApi('users', { id: 1, is_active: false }).is_active).toBe('No')
    expect(fromApi('roles', { id: 1, permissions: [{ id: 2 }] }).perms).toEqual([2])
  })
  it('sends only what the form asks for', () => {
    expect(toApi('copies', { id: 3, book_id: '2', barcode: ' B1 ', shelf_location: '', status: 'On loan', book: {} }))
      .toEqual({ book_id: 2, barcode: 'B1', shelf_location: null, status: 'On Loan' })
    expect(toApi('users', { username: 'a', email: 'a@b.co', role_id: '1', password: '', is_active: 'No' }))
      .toEqual({ username: 'a', email: 'a@b.co', role_id: 1, is_active: false })
    expect(toApi('loans', { copy_id: 1, member_id: 1, processed_by_user_id: 9, return_date: '' })).not.toHaveProperty('processed_by_user_id')
  })
})

describe('requests', () => {
  it('loads every page of a table', async () => {
    fetch.mockResolvedValueOnce(answer(200, { data: [{ id: 1 }], meta: { last_page: 2 } }))
    fetch.mockResolvedValueOnce(answer(200, { data: [{ id: 2 }], meta: { last_page: 2 } }))
    expect((await loadTable('copies')).map((r) => r.id)).toEqual([1, 2])
    expect(sent(1)[1]).toBe('/api/v1/book-copies?per_page=100&page=2')
  })
  it('saves a new role, then its permissions', async () => {
    fetch.mockResolvedValue(answer(200, { data: { id: 7 } }))
    await save('roles', { role_name: 'Guest', description: '', perms: [1] })
    expect(sent(0)).toEqual(['POST', '/api/v1/roles', { role_name: 'Guest', description: null }])
    expect(sent(1)).toEqual(['POST', '/api/v1/roles/7/permissions', { permissions: [1] }])
  })
  it('gives each form field its own message', async () => {
    fetch.mockResolvedValue(answer(422, { message: 'Bad', errors: { isbn: ['Taken'], 'authors.0': ['Unknown'] } }))
    await expect(request('POST', '/books', {})).rejects.toMatchObject({ fields: { isbn: 'Taken', authors: 'Unknown' } })
  })
  it('creates an account and signs in to it', async () => {
    const account = { username: 'new', email: 'new@example.org', password: 'secret123', password_confirmation: 'secret123' }
    fetch.mockResolvedValueOnce(answer(201, { token: 'fresh' }))
    fetch.mockResolvedValueOnce(answer(200, { data: { id: 5 } }))
    expect(await register(account)).toEqual({ id: 5 })
    expect(sent(0)).toEqual(['POST', '/api/v1/register', account])
    expect(fetch.mock.calls[1][1].headers.Authorization).toBe('Bearer fresh')
  })
  it('signs out when the token is no longer valid', async () => {
    session.token = 'old'
    session.onExpired = vi.fn()
    fetch.mockResolvedValue(answer(401, { message: 'Unauthenticated.' }))
    await expect(request('GET', '/books')).rejects.toMatchObject({ status: 401 })
    expect(session.token).toBeNull()
    expect(session.onExpired).toHaveBeenCalled()
  })
  it('says so when the backend is not running', async () => {
    fetch.mockResolvedValue(answer(500))
    await expect(request('GET', '/books')).rejects.toThrow(/reach the backend/)
  })
})

it('follows the role’s permissions', () => {
  const user = { role: { permissions: [{ permission_key: 'catalog.view' }, { permission_key: 'members.manage' }] } }
  expect([canView(user, 'books'), canManage(user, 'books'), canView(user, 'loans')]).toEqual([true, false, false])
  expect([canView(user, 'users'), canManage(user, 'users'), canManage(user, 'permissions')]).toEqual([true, false, false])
})
