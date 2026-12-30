/** Full-page note while loading, or when the backend can't be reached. */
export default function Message({ text, onRetry, retryLabel = 'Try again' }) {
  return (
    <main className="flex min-h-dvh flex-col items-center justify-center gap-4 px-4 text-center">
      <p role="status" className="text-lg font-bold">{text}</p>
      {onRetry && <button type="button" className="btn btn-secondary" onClick={onRetry}>{retryLabel}</button>}
    </main>
  )
}
