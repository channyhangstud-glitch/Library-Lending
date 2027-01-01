import { CloseIcon } from './Icons.jsx'
import Modal from './Modal.jsx'

export default function Drawer({ title, subtitle, onClose, children }) {
  return (
    <Modal label={title} onClose={onClose} className="ml-auto h-dvh max-h-none w-full max-w-[520px]">
      <div className="flex h-full flex-col">
        <div className="flex items-start justify-between gap-4 bg-blush px-6 py-5">
          <div>
            <h2 className="text-2xl leading-tight font-extrabold">{title}</h2>
            <p className="mt-1 text-muted">{subtitle}</p>
          </div>
          <button type="button" aria-label="Close" onClick={onClose} className="btn-icon hover:bg-blush-strong"><CloseIcon /></button>
        </div>
        {children}
      </div>
    </Modal>
  )
}

export const DrawerFooter = ({ children }) => (
  <div className="flex justify-end gap-2 border-t border-line px-6 py-4">{children}</div>
)
