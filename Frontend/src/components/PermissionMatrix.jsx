import PageHeader from './PageHeader.jsx'

export default function PermissionMatrix({ db, editable, onToggle }) {
  return (
    <>
      <PageHeader title="Role permissions" intro={editable ? 'Tick what each role may do. Changes apply at once.' : 'What each role may do.'} />
      <div className="overflow-x-auto rounded-lg border border-line">
        <table className="w-full min-w-[640px] text-left">
          <thead className="bg-blush">
            <tr>
              <th scope="col" className="px-3 py-3 font-bold">Permission</th>
              {db.roles.map((r) => <th key={r.id} scope="col" className="px-3 py-3 text-center font-bold">{r.role_name}</th>)}
            </tr>
          </thead>
          <tbody className="divide-y divide-line/60">
            {db.permissions.map((p) => (
              <tr key={p.id} className="hover:bg-blush-light">
                <th scope="row" className="px-3 py-2 font-normal">
                  <span className="block font-bold">{p.description || p.permission_key}</span>
                  <span className="font-mono text-[13px] text-muted">{p.permission_key}</span>
                </th>
                {db.roles.map((r) => (
                  <td key={r.id} className="text-center">
                    <label className="inline-flex size-12 cursor-pointer items-center justify-center">
                      <input type="checkbox" className="size-5.5 accent-berry" checked={r.perms.includes(p.id)} disabled={!editable}
                        aria-label={`${r.role_name}: ${p.description}`} onChange={() => onToggle(r, p)} />
                    </label>
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </>
  )
}
