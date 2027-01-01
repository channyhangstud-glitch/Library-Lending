import { useEffect, useState } from 'react'
import ConfirmDelete from './components/ConfirmDelete.jsx'
import ListPage from './components/ListPage.jsx'
import Message from './components/Message.jsx'
import PermissionMatrix from './components/PermissionMatrix.jsx'
import RecordDetails from './components/RecordDetails.jsx'
import RecordForm from './components/RecordForm.jsx'
import Sidebar from './components/Sidebar.jsx'
import SignIn from './components/SignIn.jsx'
import Toast from './components/Toast.jsx'
import { NAV } from './data/entities.js'
import { useHashRoute } from './hooks/useHashRoute.js'
import { useLibrary } from './hooks/useLibrary.js'
import { useSession } from './hooks/useSession.js'
import { canManage, canView } from './lib/access.js'
import * as api from './lib/api.js'
import { find, labelOf, loanTitle } from './lib/records.js'

const ROUTES = NAV.flatMap((g) => g.items)

export default function App() {
  const { status, user, message, retry, signIn, register, signOut } = useSession()
  if (status === 'checking') return <Message text="Loading…" />
  if (status === 'error') return <Message text={message} onRetry={retry} />
  if (status === 'out') return <SignIn message={message} onSignIn={signIn} onRegister={register} />

  const routes = ROUTES.filter((r) => canView(user, r))
  if (!routes.length) return <Message text="Your role has no access yet. Ask an administrator." onRetry={signOut} retryLabel="Sign out" />
  return <Desk key={user.id} user={user} routes={routes} onSignOut={signOut} />
}

function Desk({ user, routes, onSignOut }) {
  const { db, error, reload, run, tell, notice, undo, dismiss } = useLibrary(user)
  const table = useHashRoute(routes, routes[0])
  const [panel, setPanel] = useState(null) // { mode: 'new' | 'view' | 'edit' | 'delete', id }
  const close = () => setPanel(null)

  // Going back in the browser closes any open panel.
  useEffect(() => setPanel(null), [table])

  if (error) return <Message text={error} onRetry={reload} />
  if (!db) return <Message text="Loading the library…" />

  const record = panel?.id && find(db, table, panel.id)
  const editable = canManage(user, table)
  const shared = { db, table, record, onClose: close }

  // Errors go back to the open panel, which shows them.
  const save = async (draft) => {
    const message = record ? 'Changes saved' : table === 'loans' ? 'Loan issued' : `Added ${labelOf(db, table, draft)}`
    await run(table, message, async () => {
      const saved = await api.save(table, draft, record)
      if (!record) return () => api.remove(table, saved.id)
      // The old password isn't known here, so that change can't be undone.
      return draft.password ? null : () => api.save(table, record, { ...draft, id: record.id })
    })
    close()
  }
  const remove = async () => {
    await run(table, `Deleted ${labelOf(db, table, record)}`, async () => { await api.remove(table, record.id) })
    close()
  }
  const returnLoan = (id) => {
    const loan = find(db, 'loans', id)
    run('loans', `${loanTitle(db, loan)} returned`, async () => {
      await api.returnLoan(id)
      return () => api.save('loans', loan, loan)
    }).catch(tell)
  }
  const togglePermission = (role, p) => {
    const perms = role.perms.includes(p.id) ? role.perms.filter((x) => x !== p.id) : [...role.perms, p.id]
    run('roles', `${role.role_name} access updated`, async () => {
      await api.setPermissions(role.id, perms)
      return () => api.setPermissions(role.id, role.perms)
    }).catch(tell)
  }

  return (
    <div className="flex h-dvh flex-col md:flex-row">
      <Sidebar db={db} route={table} routes={routes} user={user} onSignOut={onSignOut} />
      <main className="min-h-0 min-w-0 flex-1 overflow-y-auto px-4 py-5 md:px-9 md:py-7">
        <div className="mx-auto flex max-w-[1240px] flex-col gap-5 pb-20">
          {table === 'access' ? (
            <PermissionMatrix db={db} editable={editable} onToggle={togglePermission} />
          ) : (
            <ListPage key={table} db={db} table={table} editable={editable}
              onOpen={(mode, id) => { dismiss(); setPanel({ mode, id }) }} onReturn={returnLoan} />
          )}
        </div>
      </main>

      {panel?.mode === 'new' && <RecordForm {...shared} record={null} onSave={save} />}
      {record && panel.mode === 'view' && <RecordDetails {...shared} editable={editable} onEdit={() => setPanel({ mode: 'edit', id: record.id })} />}
      {record && panel.mode === 'edit' && <RecordForm {...shared} onSave={save} />}
      {record && panel.mode === 'delete' && <ConfirmDelete {...shared} onDelete={remove} />}
      {notice && <Toast message={notice.message} onUndo={notice.undo && undo} onDismiss={dismiss} />}
    </div>
  )
}
