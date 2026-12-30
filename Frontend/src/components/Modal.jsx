import { useEffect, useRef } from 'react'

/** Native modal dialog: the browser handles focus trapping, Escape and focus return. */
export default function Modal({ label, onClose, className, children }) {
  const ref = useRef(null)
  useEffect(() => {
    const dialog = ref.current
    dialog.showModal()
    return () => dialog.close()
  }, [])
  return (
    <dialog ref={ref} aria-label={label} className={`bg-surface text-ink ${className}`}
      onCancel={(e) => { e.preventDefault(); onClose() }}>
      {children}
    </dialog>
  )
}
