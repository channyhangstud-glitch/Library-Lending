import { useEffect, useState } from 'react'
import * as api from '../lib/api.js'

/** Who is signed in. status: checking | in | out | error */
export function useSession() {
  const [state, setState] = useState({ status: api.session.token ? 'checking' : 'out', user: null, message: '' })
  const out = (message = '') => setState({ status: 'out', user: null, message })

  const check = async () => {
    setState({ status: 'checking', user: null, message: '' })
    try {
      setState({ status: 'in', user: await api.me(), message: '' })
    } catch (error) {
      if (error.status !== 401) setState({ status: 'error', user: null, message: error.message })
    }
  }
  useEffect(() => {
    api.session.onExpired = () => out('Your sign-in has ended. Sign in again.')
    if (api.session.token) check()
  }, [])

  return {
    ...state,
    retry: check,
    signIn: async (email, password) => setState({ status: 'in', user: await api.signIn(email, password), message: '' }),
    register: async (account) => setState({ status: 'in', user: await api.register(account), message: '' }),
    signOut: async () => {
      await api.signOut().catch(() => {})
      out()
    },
  }
}
