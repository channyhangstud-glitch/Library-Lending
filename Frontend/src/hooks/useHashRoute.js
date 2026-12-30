import { useEffect, useState } from 'react'

/** Current section from the URL hash (#books), so back, forward and bookmarks work. */
export function useHashRoute(valid, fallback) {
  const read = () => {
    const name = window.location.hash.slice(1)
    return valid.includes(name) ? name : fallback
  }
  const [route, setRoute] = useState(read)
  useEffect(() => {
    const onChange = () => setRoute(read())
    window.addEventListener('hashchange', onChange)
    return () => window.removeEventListener('hashchange', onChange)
  })
  return route
}
