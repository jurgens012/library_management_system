# Implementation Status

## Session 1 — Foundation, RBAC, and access control

Complete and preserved. The system roles are Admin, Librarian, and Member.
The existing permission catalogue contains 61 permissions and 104 role grants.
Authorization uses Laravel Gates and the `can` middleware. No development
user account is created by the system seeders.

## Session 2 — Catalogue and physical inventory

Complete:

- Added authors, categories, books, physical copies, and timestamped
  book-author/book-category relationships.
- Added indexed catalogue search, category/year/availability filters,
  eager-loaded relationships, and pagination.
- Added catalogue and inventory create/edit/detail interfaces with validation
  feedback and empty states.
- Added session login/logout, login throttling, and an interactive
  `library:provision-admin` command for the first Admin account. Public
  registration and seeded credentials are not provided.
- Enforced existing `books.create/update`, `authors.create/update`,
  `categories.create/update`, and `copies.create/update` permissions on writes.
  Public readers and Members may browse but cannot perform catalogue writes.
- Omitted delete endpoints. The database prevents deleting books that still
  have physical copies.

The six catalogue migrations were previewed and applied additively. They
created `authors`, `categories`, `books`, `book_copies`, `book_author`, and
`book_category`; they did not modify existing RBAC or user records.

### Inventory boundary

Copy conditions are `new`, `good`, `fair`, `poor`, and `damaged`; statuses are
`available`, `borrowed`, `reserved`, and `withdrawn`. New copies are available.
This session does not implement borrowing, returning, renewals, reservations,
charges, or payments. Withdrawal is guarded by current `available` status;
circulation-history retention rules must be added alongside Session 3's
circulation records.

## Verification

The catalogue and authentication behavior is covered by Pest feature tests.
The full Pest suite passed (32 tests, 168 assertions), Pint passed for all
changed PHP files, and the Vite production build completed. The six catalogue
migrations are recorded as applied, and the resulting MySQL columns, indexes,
and foreign keys were inspected. Existing RBAC counts remain 3 roles, 61
permissions, and 104 grants; no users or catalogue records were created.

## Next milestone

Session 3 should implement borrowing, operating hours, renewals, reservations,
charges, and payments, while integrating the circulation-history retention
rules for physical copies.
