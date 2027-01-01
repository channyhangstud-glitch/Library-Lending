import { useState } from 'react'

export default function SignIn({ message, onSignIn }) {
  const [error, setError] = useState(message)
  const [busy, setBusy] = useState(false)

  const submit = async (e) => {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    setBusy(true)
    setError('')
    try {
      await onSignIn(form.get('email').trim(), form.get('password'))
    } catch (err) {
      setError(err.status === 422 ? 'That email and password don’t match an active account.' : err.message)
      setBusy(false)
    }
  }

  return (
    <main className="flex min-h-dvh items-center justify-center px-4 py-10">
      <form onSubmit={submit} className="flex w-full max-w-[400px] flex-col gap-4.5 rounded-[10px] border border-line bg-surface p-6.5">
        <div>
          <h1 className="text-[28px] leading-tight font-extrabold">Lending desk</h1>
          <p className="mt-1 text-muted">Sign in to open the library.</p>
        </div>
        <div className="flex flex-col gap-1.5">
          <label htmlFor="email" className="font-semibold">Email</label>
          <input id="email" name="email" type="email" required autoComplete="username" className="field h-11.5" />
        </div>
        <div className="flex flex-col gap-1.5">
          <label htmlFor="password" className="font-semibold">Password</label>
          <input id="password" name="password" type="password" required autoComplete="current-password" className="field h-11.5" />
        </div>
        {error && <p role="alert" className="text-alert-text">{error}</p>}
        <button type="submit" disabled={busy} className="btn btn-primary">{busy ? 'Signing in…' : 'Sign in'}</button>
      </form>
    </main>
  )
}
