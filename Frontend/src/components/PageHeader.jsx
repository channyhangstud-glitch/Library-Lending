export default function PageHeader({ title, intro, children }) {
  return (
    <header className="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
      <div>
        <h1 className="text-[34px] leading-tight font-extrabold">{title}</h1>
        <p className="mt-1 text-muted">{intro}</p>
      </div>
      {children}
    </header>
  )
}
