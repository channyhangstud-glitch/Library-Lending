// Which permission each section needs. The backend checks again on every request.
const CATALOG = { view: ['catalog.view'], manage: 'catalog.manage' }

const RULES = {
  loans: { view: ['loans.view'], manage: 'loans.manage' },
  members: { view: ['members.view'], manage: 'members.manage' },
  books: CATALOG,
  copies: CATALOG,
  authors: CATALOG,
  publishers: CATALOG,
  categories: CATALOG,
  users: { view: ['users.manage', 'members.manage'], manage: 'users.manage' },
  roles: { view: ['roles.view'], manage: 'roles.manage' },
  permissions: { view: ['roles.view'], manage: null }, // The keys are fixed in the backend's code.
  access: { view: ['roles.view'], manage: 'roles.manage' },
}

const has = (user, key) => (user.role?.permissions ?? []).some((p) => p.permission_key === key)

export const canView = (user, section) => RULES[section].view.some((key) => has(user, key))
export const canManage = (user, section) => has(user, RULES[section].manage)
