import { daysFromToday, formatDate } from '../lib/dates.js'
import { dependentsOf, find, labelOf, loanTitle, namesOf, statusOf } from '../lib/records.js'
import StatusChip from './StatusChip.jsx'

// Each column has value() for sorting and searching, and optionally render().
// The first column names the row; its sub() is the small second line.
const col = (label, value, render) => ({ label, value, render })
const code = (label, key) => col(label, (r) => r[key], (r) => <span className="font-mono text-sm whitespace-nowrap">{r[key]}</span>)
const status = (table) => col('Status', (r) => statusOf(table, r), (r) => <StatusChip status={statusOf(table, r)} />)

function dueNote(loan) {
  if (loan.return_date) return `Back ${formatDate(loan.return_date)}`
  const days = daysFromToday(loan.due_date)
  const text = `${Math.abs(days)} day${Math.abs(days) === 1 ? '' : 's'}`
  return days === 0 ? 'Today' : days < 0 ? `${text} late` : `In ${text}`
}

export function columnsFor(db, table) {
  // How many records in another table point at this one.
  const uses = (label, other) => col(label, (r) =>
    dependentsOf(db, table, r.id).find((d) => d.table === other)?.records.length ?? 0)
  switch (table) {
    case 'loans': return [
      { ...col('Book', (r) => loanTitle(db, r)), sub: (r) => `Loan ${r.id}, ${find(db, 'copies', r.copy_id)?.barcode}` },
      col('Member', (r) => labelOf(db, 'members', find(db, 'members', r.member_id))),
      col('Issued', (r) => r.issue_date, (r) => <span className="whitespace-nowrap">{formatDate(r.issue_date)}</span>),
      col('Due', (r) => r.due_date, (r) => (
        <span className="whitespace-nowrap">
          {formatDate(r.due_date)}
          <span className={`block text-[13px] ${statusOf('loans', r) === 'Overdue' ? 'text-alert-text' : 'text-muted'}`}>{dueNote(r)}</span>
        </span>
      )),
      status(table),
    ]
    case 'members': return [
      { ...col('Name', (r) => r.full_name), sub: (r) => r.email },
      col('Phone', (r) => r.phone),
      col('Type', (r) => r.member_type),
      col('Books out', (r) => db.loans.filter((l) => l.member_id === r.id && !l.return_date).length),
      status(table),
    ]
    case 'books': {
      const copies = (r) => db.copies.filter((c) => c.book_id === r.id)
      const available = (r) => copies(r).filter((c) => c.status === 'Available').length
      return [
        { ...col('Title', (r) => r.title), sub: (r) => [namesOf(db, 'authors', r.authors), r.publication_year].filter(Boolean).join(', ') },
        code('ISBN', 'isbn'),
        col('Publisher', (r) => labelOf(db, 'publishers', find(db, 'publishers', r.publisher_id))),
        col('Categories', (r) => namesOf(db, 'categories', r.categories)),
        col('Copies available', available, (r) => `${available(r)} of ${copies(r).length}`),
      ]
    }
    case 'copies': return [
      { ...col('Book', (r) => labelOf(db, 'books', find(db, 'books', r.book_id))), sub: (r) => `Copy ${r.id}` },
      code('Barcode', 'barcode'),
      col('Shelf', (r) => r.shelf_location),
      status(table),
    ]
    case 'authors': return [col('Name', (r) => r.full_name), col('Biography', (r) => r.biography), uses('Books', 'books')]
    case 'publishers': return [col('Name', (r) => r.publisher_name), col('Address', (r) => r.address), col('Phone', (r) => r.phone), uses('Books', 'books')]
    case 'categories': return [col('Name', (r) => r.category_name), uses('Books', 'books')]
    case 'users': return [
      { ...col('Username', (r) => r.username), sub: (r) => r.email },
      col('Role', (r) => labelOf(db, 'roles', find(db, 'roles', r.role_id))),
      status(table),
    ]
    case 'roles': return [
      { ...col('Role', (r) => r.role_name), sub: (r) => r.description },
      uses('Users', 'users'),
      col('Permissions', (r) => r.perms.length, (r) => `${r.perms.length} of ${db.permissions.length}`),
    ]
    case 'permissions': return [
      col('Description', (r) => r.description),
      code('Key', 'permission_key'),
      col('Given to', (r) => db.roles.filter((x) => x.perms.includes(r.id)).map((x) => x.role_name).join(', ') || 'No role'),
    ]
    default: return []
  }
}
