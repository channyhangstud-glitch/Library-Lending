import { useCallback, useEffect, useRef, useState } from 'react'
import { ENTITIES } from '../data/entities.js'
import { canView } from '../lib/access.js'
import { loadTable } from '../lib/api.js'

const TABLES = Object.keys(ENTITIES)
const EMPTY = Object.fromEntries(TABLES.map((t) => [t, []]))
// Saving a loan also changes the status of its copy.
const affected = (table) => (table === 'loans' ? ['loans', 'copies'] : [table])

/** Everything the signed-in person may see, loaded from the API, with one step of undo. */
export function useLibrary(user) {
  const [db, setDb] = useState(null)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState(null) // { message, table, undo }
  const busy = useRef(false)

  const load = useCallback(async (tables) => {
    const visible = tables.filter((t) => canView(user, t))
    const rows = await Promise.all(visible.map(loadTable))
    setDb((old) => ({ ...(old ?? EMPTY), ...Object.fromEntries(visible.map((t, i) => [t, rows[i]])) }))
  }, [user])

  const reload = useCallback(() => {
    setError('')
    return load(TABLES).catch((e) => setError(e.message))
  }, [load])
  useEffect(() => { reload() }, [reload])

  /** Runs one change, then reloads what it touched. `action` may return an undo function. */
  const run = async (table, message, action) => {
    if (busy.current) throw new Error('One moment, the last change is still being saved.')
    busy.current = true
    try {
      const undo = await action()
      await load(affected(table)).catch((e) => setError(e.message)) // Saved, but the lists are out of date.
      setNotice({ message, table, undo })
    } finally {
      busy.current = false
    }
  }
  const tell = (e) => setNotice({ message: e.message })
  const undo = () => run(notice.table, 'Undone', async () => { await notice.undo() }).catch(tell)
  const dismiss = useCallback(() => setNotice(null), [])

  return { db, error, reload, run, tell, notice, undo, dismiss }
}
