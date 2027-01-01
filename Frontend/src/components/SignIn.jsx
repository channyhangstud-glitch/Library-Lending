import { useState } from 'react'

const EMAIL = { name: 'email', label: 'Email', type: 'email', autoComplete: 'username', maxLength: 100 }

const FORMS = {
  signIn: {
    intro: 'Sign in to open the library.',
    submit: 'Sign in', busy: 'Signing in…',
    ask: 'New here?', other: 'Create an account',
    fields: [EMAIL, { name: 'password', label: 'Password', type: 'password', autoComplete: 'current-password' }],
  },
  register: {
    intro: 'Create an account to browse the library.',
    submit: 'Create account', busy: 'Creating account…',
    ask: 'Already have an account?', other: 'Sign in',
    fields: [
      { name: 'username', label: 'Username', type: 'text', autoComplete: 'nickname', maxLength: 50 },
      EMAIL,
      { name: 'password', label: 'Password', type: 'password', autoComplete: 'new-password', minLength: 8, hint: 'At least 8 characters' },
      { name: 'password_confirmation', label: 'Repeat password', type: 'password', autoComplete: 'new-password' },
    ],
  },
}

export default function SignIn({ message, onSignIn, onRegister }) {
  const [mode, setMode] = useState('signIn')
  const [error, setError] = useState(message)
  const [errors, setErrors] = useState({}) // one message per field
  const [busy, setBusy] = useState(false)
  const form = FORMS[mode]

  const swap = () => {
    setMode(mode === 'signIn' ? 'register' : 'signIn')
    setError('')
    setErrors({})
  }

  const submit = async (e) => {
    e.preventDefault()
    const values = Object.fromEntries(new FormData(e.currentTarget))
    values.email = values.email.trim()
    setError('')
    setErrors({})
    if (mode === 'register' && values.password !== values.password_confirmation) {
      setErrors({ password_confirmation: 'The passwords don’t match.' })
      return
    }
    setBusy(true)
    try {
      if (mode === 'register') await onRegister({ ...values, username: values.username.trim() })
      else await onSignIn(values.email, values.password)
    } catch (err) {
      if (mode === 'register' && err.fields) setErrors(err.fields)
      else setError(err.status === 422 ? 'That email and password don’t match an active account.' : err.message)
      setBusy(false)
    }
  }

  return (
    <main className="flex min-h-dvh items-center justify-center px-4 py-10">
      <div className="w-full max-w-[400px] rounded-[10px] border border-line bg-surface p-6.5">
        <form key={mode} onSubmit={submit} className="flex flex-col gap-4.5">
          <div>
            <h1 className="text-[28px] leading-tight font-extrabold">Lending desk</h1>
            <p className="mt-1 text-muted">{form.intro}</p>
          </div>
          {form.fields.map(({ name, label, hint, ...input }) => {
            const note = errors[name] || hint
            return (
              <div key={name} className="flex flex-col gap-1.5">
                <label htmlFor={name} className="font-semibold">{label}</label>
                <input id={name} name={name} required {...input} className="field h-11.5"
                  aria-invalid={errors[name] ? true : undefined} aria-describedby={note ? `${name}-note` : undefined} />
                {note && (
                  <span id={`${name}-note`} role={errors[name] ? 'alert' : undefined}
                    className={`text-sm ${errors[name] ? 'text-alert-text' : 'text-muted'}`}>{note}</span>
                )}
              </div>
            )
          })}
          {error && <p role="alert" className="text-alert-text">{error}</p>}
          <button type="submit" disabled={busy} className="btn btn-primary">{busy ? form.busy : form.submit}</button>
        </form>
        <p className="mt-3 text-center text-muted">
          {form.ask}{' '}
          <button type="button" disabled={busy} onClick={swap} className="min-h-11 px-1 font-bold text-link hover:underline">{form.other}</button>
        </p>
      </div>
    </main>
  )
}
