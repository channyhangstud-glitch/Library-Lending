// Describes every section: its wording and its form fields.
// auto: filled in by the backend, so shown but not asked for. editOnly: not asked for on a new record.
// type: text | email | tel | number | date | password | area | select | ref | multi
const field = (key, label, type, extra) => ({ key, label, type, ...extra })

export const ENTITIES = {
  loans: {
    title: 'Loans', one: 'loan', many: 'loans', add: 'Issue a loan',
    intro: 'Who has what, and when it comes back.',
    fields: [
      field('member_id', 'Member', 'ref', { ref: 'members', required: true, full: true }),
      field('copy_id', 'Book copy', 'ref', { ref: 'copies', required: true, full: true }),
      field('issue_date', 'Issue date', 'date', { required: true }),
      field('due_date', 'Due date', 'date', { required: true }),
      field('processed_by_user_id', 'Processed by', 'ref', { ref: 'users', auto: true }),
      field('return_date', 'Return date', 'date', { editOnly: true, hint: 'Leave empty while on loan' }),
    ],
  },
  members: {
    title: 'Members', one: 'member', many: 'members', add: 'Add a member',
    intro: 'People who can borrow from the library.',
    fields: [
      field('full_name', 'Full name', 'text', { required: true, full: true }),
      field('email', 'Email', 'email', { required: true, unique: true }),
      field('phone', 'Phone', 'tel'),
      field('member_type', 'Member type', 'select', { options: ['Student', 'Teacher', 'Public'] }),
      field('status', 'Status', 'select', { options: ['Active', 'Inactive', 'Suspended', 'Expired'] }),
      field('user_id', 'Linked user account', 'ref', { ref: 'users', required: true, full: true, hint: 'Each member needs their own account. Add it under Users first.' }),
    ],
  },
  books: {
    title: 'Books', one: 'book', many: 'books', add: 'Add a book',
    intro: 'Titles in the catalogue, with their authors and categories.',
    fields: [
      field('title', 'Title', 'text', { required: true, full: true }),
      field('isbn', 'ISBN', 'text', { required: true, unique: true }),
      field('publication_year', 'Publication year', 'number'),
      field('publisher_id', 'Publisher', 'ref', { ref: 'publishers', required: true, full: true }),
      field('authors', 'Authors', 'multi', { ref: 'authors', required: true, full: true }),
      field('categories', 'Categories', 'multi', { ref: 'categories', full: true }),
    ],
  },
  copies: {
    title: 'Book copies', one: 'copy', many: 'copies', add: 'Add a copy',
    intro: 'Every physical copy, its barcode and its shelf.',
    fields: [
      field('book_id', 'Book', 'ref', { ref: 'books', required: true, full: true }),
      field('barcode', 'Barcode', 'text', { required: true, unique: true }),
      field('shelf_location', 'Shelf location', 'text'),
      field('status', 'Status', 'select', {
        options: ['Available', 'On loan', 'Damaged', 'Lost'], full: true,
        hint: '“On loan” is set by issuing and returning loans.',
      }),
    ],
  },
  authors: {
    title: 'Authors', one: 'author', many: 'authors', add: 'Add an author',
    intro: 'Writers credited in the catalogue.',
    fields: [
      field('full_name', 'Full name', 'text', { required: true, full: true }),
      field('biography', 'Biography', 'area', { full: true }),
    ],
  },
  publishers: {
    title: 'Publishers', one: 'publisher', many: 'publishers', add: 'Add a publisher',
    intro: 'Publishers and how to reach them.',
    fields: [
      field('publisher_name', 'Publisher name', 'text', { required: true, full: true }),
      field('address', 'Address', 'area', { full: true }),
      field('phone', 'Phone', 'tel', { full: true }),
    ],
  },
  categories: {
    title: 'Categories', one: 'category', many: 'categories', add: 'Add a category',
    intro: 'Subjects used to group books.',
    fields: [field('category_name', 'Category name', 'text', { required: true, unique: true, full: true })],
  },
  users: {
    title: 'Users', one: 'user', many: 'users', add: 'Add a user',
    intro: 'Accounts that can sign in.',
    fields: [
      field('username', 'Username', 'text', { required: true, unique: true }),
      field('role_id', 'Role', 'ref', { ref: 'roles', required: true }),
      field('email', 'Email', 'email', { required: true, unique: true, full: true }),
      field('password', 'Password', 'password', { full: true, hint: 'At least 8 characters. When editing, leave empty to keep the old one.' }),
      field('is_active', 'Can sign in', 'select', { options: ['Yes', 'No'] }),
    ],
  },
  roles: {
    title: 'Roles', one: 'role', many: 'roles', add: 'Add a role',
    intro: 'Job types, and what each may do.',
    fields: [
      field('role_name', 'Role name', 'text', { required: true, unique: true, full: true }),
      field('description', 'Description', 'area', { full: true }),
      field('perms', 'Permissions', 'multi', { ref: 'permissions', full: true }),
    ],
  },
  permissions: {
    title: 'Permissions', one: 'permission', many: 'permissions', add: 'Add a permission',
    intro: 'Single actions that a role can be allowed to do.',
    fields: [
      field('permission_key', 'Permission key', 'text', { required: true, unique: true, full: true }),
      field('description', 'Description', 'area', { required: true, full: true }),
    ],
  },
}

export const NAV = [
  { group: 'Lending', items: ['loans', 'members'] },
  { group: 'Catalogue', items: ['books', 'copies', 'authors', 'publishers', 'categories'] },
  { group: 'Staff and access', items: ['users', 'roles', 'permissions', 'access'] },
]

// Foreign keys pointing at each table. A record in use can't be deleted.
export const DEPENDENTS = {
  books: [['copies', 'book_id']],
  copies: [['loans', 'copy_id']],
  members: [['loans', 'member_id']],
  users: [['members', 'user_id'], ['loans', 'processed_by_user_id']],
  roles: [['users', 'role_id']],
  publishers: [['books', 'publisher_id']],
  authors: [['books', 'authors']],
  categories: [['books', 'categories']],
}
