import { ENTITIES, NAV } from '../data/entities.js'

export default function Sidebar({ db, route, routes, user, onSignOut }) {
  return (
    <aside className="flex shrink-0 flex-col gap-2 bg-plum px-4 py-3 text-white md:w-60 md:gap-4 md:px-3.5 md:py-6">
      <div className="flex items-center justify-between gap-4 md:px-2.5">
        <span className="text-xl leading-tight font-extrabold">Lending desk</span>
        <button type="button" onClick={onSignOut} className="min-h-11 rounded-md px-2 text-sm text-plum-text hover:bg-plum-soft md:hidden">
          Sign out
        </button>
      </div>
      <nav aria-label="Sections" className="flex min-h-0 gap-1 overflow-x-auto [scrollbar-width:none] md:flex-1 md:flex-col md:overflow-y-auto">
        {NAV.map(({ group, items }) => ({ group, items: items.filter((key) => routes.includes(key)) })).filter((g) => g.items.length).map(({ group, items }) => (
          <div key={group} className="flex shrink-0 gap-1 md:flex-col md:gap-0.5">
            <div className="hidden px-2.5 pt-3 pb-1 text-[13px] text-plum-text md:block">{group}</div>
            {items.map((key) => {
              const active = key === route
              return (
                <a key={key} href={`#${key}`} aria-current={active ? 'page' : undefined}
                  className={`flex min-h-11 items-center justify-between gap-3 rounded-md px-2.5 font-semibold whitespace-nowrap -outline-offset-3! ${active ? 'bg-blush-strong text-white' : 'hover:bg-plum-soft'}`}>
                  {ENTITIES[key]?.title ?? 'Role permissions'}
                  {db[key] && <span className="text-[13px] font-medium">{db[key].length}</span>}
                </a>
              )
            })}
          </div>
        ))}
      </nav>
      <div className="hidden md:block">
        <p className="px-2.5 pb-2 text-sm wrap-anywhere">
          <span className="block font-semibold">{user.username}</span>
          <span className="text-plum-text">{user.role?.role_name}</span>
        </p>
        <button type="button" onClick={onSignOut} className="min-h-11 w-full rounded-md border border-plum-line px-2.5 text-left text-sm text-plum-text hover:bg-plum-soft">
          Sign out
        </button>
      </div>
    </aside>
  )
}
