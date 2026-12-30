export default function Toast({ message, onUndo, onDismiss }) {
  return (
    <div role="status" className="fixed bottom-5 left-1/2 z-10 flex w-max max-w-[calc(100%-32px)] -translate-x-1/2 items-center gap-2 rounded-lg border border-line-strong bg-blush-strong py-1.5 pr-2 pl-4.5 text-white">
      <span>{message}</span>
      {onUndo && <button type="button" onClick={onUndo} className="min-h-11 px-3 font-bold text-[#ffb3d9]">Undo</button>}
      <button type="button" onClick={onDismiss} className="min-h-11 px-3">Dismiss</button>
    </div>
  )
}
