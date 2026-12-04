# Database Design

The application uses MySQL. The original RBAC migrations are preserved. The
Session 1 corrective migration completed the four already-applied RBAC tables
without dropping their retained surrogate pivot IDs. The six catalogue
migrations were reviewed as additive table creations and applied without
changing existing records.

## RBAC tables

- `roles`: auto-incrementing `id`, unique `name` (50 characters), nullable
  `description`, and timestamps.
- `permissions`: auto-incrementing `id`, unique `name` (100 characters),
  nullable `description`, and timestamps.
- `role_user`: retained surrogate `id`, `role_id`, `user_id`, timestamps,
  cascading foreign keys, and a unique `(role_id, user_id)` constraint.
- `permission_role`: retained surrogate `id`, `permission_id`, `role_id`,
  timestamps, cascading foreign keys, and a unique
  `(permission_id, role_id)` constraint.

All RBAC foreign-key columns are unsigned big integers compatible with the
referenced IDs. User, role, and permission relationships include pivot
timestamps.

## Catalogue tables

- `authors`: `id`, indexed `name`, nullable text `biography`, and timestamps.
  Author names are not required to be unique; a book can have multiple authors.
- `categories`: `id`, unique `name`, nullable text `description`, and
  timestamps.
- `books`: `id`, required `title`, nullable `isbn` (20 characters),
  `description`, `publisher`, `publication_year` (unsigned small integer),
  `edition`, `language` (50 characters), `cover_image_path`, and timestamps.
  Title, ISBN, publisher, and publication year have indexes. ISBN is optional
  and is not unique.
- `book_copies`: `id`, `book_id`, unique `accession_number`, nullable unique
  `barcode`, nullable `acquisition_date`, nullable `acquisition_cost`
  (`decimal(12, 2)`), `condition`, `status`, nullable `shelf_location`,
  nullable text `notes`, and timestamps. The `(book_id, status)` and
  `shelf_location` indexes support inventory lookups. `book_id` is a
  restrictive foreign key so a book with physical copies cannot be deleted.
- `book_author`: `book_id`, `author_id`, and timestamps, with cascading foreign
  keys and a unique `(book_id, author_id)` constraint.
- `book_category`: `book_id`, `category_id`, and timestamps, with cascading
  foreign keys and a unique `(book_id, category_id)` constraint.

The `Book`/`Author` relationship explicitly names `book_author`, since that
required table name differs from Laravel's default alphabetical pivot name.
`Book`/`Category` uses `book_category`. Both are many-to-many relationships
with pivot timestamps. Books have many copies; each copy belongs to one book.

Copy conditions are stored as strings backed by the application values `new`,
`good`, `fair`, `poor`, and `damaged`. Inventory statuses are `available`,
`borrowed`, `reserved`, and `withdrawn`. Condition and status are separate.
This session initializes copies as `available` and only supports withdrawal
from that current status; it does not implement circulation transitions.

## Migration and retention notes

The catalogue tables were added by the six Session 2 migrations:
authors, categories, books, book copies, book-author, and book-category.
They create new tables and indexes; no existing data is rewritten or removed.
There are no catalogue delete endpoints. The copy foreign key provides an
additional database guard against deleting books that still have inventory.

## Session 3 migration definitions

The nine additive Session 3 migrations create new tables only; they do not
alter existing RBAC or catalogue tables. They are applied in migration batch
5. The library settings seeder has also run.

- `library_settings`: singleton row conventionally keyed by `id = 1`, with
  `library_timezone` (default `Africa/Nairobi`), nullable
  `fine_restriction_threshold` (`decimal(12, 2)`), disabled-by-default
  `fine_restriction_enabled`, a settings `version`, nullable `updated_by`, and
  timestamps. The threshold is intentionally unconfigured by default.
- `weekly_operating_hours`: ISO weekday (`1` Monday through `7` Sunday),
  opening/closing times, `is_enabled`, and timestamps. Unique
  `(day_of_week, opens_at)` and weekday/closing indexes support the calendar.
- `calendar_exceptions`: date, `kind` (`holiday`, `closure`, or
  `opening_override`), optional opening/closing times and label, active flag,
  timestamps, and a date/kind index. Historical entries are deactivated, not
  deleted. An active opening override adds its interval to that date's weekly
  schedule; overlapping and adjacent intervals are merged. Holidays suppress
  all intervals, while closures subtract their periods from weekly and
  additional intervals.
- `loans`: restrictive member and physical-copy foreign keys, nullable
  staff references, checkout/due/return datetimes, renewal count, policy JSON
  snapshot, timestamps, and indexes for active member/copy loans and due-date
  queries.
- `loan_renewals`: restrictive loan reference, nullable staff reference,
  sequence number, renewed/prior-due/new-due datetimes, operating minutes
  added, timestamps, and unique `(loan_id, sequence_number)`.
- `reservations`: restrictive member, title, and optional allocated-copy
  references; nullable allocator; status and requested/allocated/fulfilled/
  cancelled datetimes; timestamps; FIFO and member-status indexes.
- `charges`: restrictive member and loan references, nullable staff reference,
  charge type (`late_fee` or `damage`), `decimal(12, 2)` amount,
  calculation/settings JSON snapshot, issue time, timestamps, unique
  `(loan_id, type)`, and member/time index. Both current charge types count as
  fines for the optional borrowing threshold.
- `payments`: restrictive member reference, nullable verifier reference,
  member-scoped idempotency key and request hash, optional receipt reference,
  `decimal(12, 2)` total, verification time, notes, timestamps, and member/time
  index.
- `payment_allocations`: restrictive payment and charge references,
  `decimal(12, 2)` amount, timestamps, unique `(payment_id, charge_id)`, and
  charge index.

User, book, copy, loan, charge, payment, and allocation foreign keys preserve
circulation and financial history instead of cascading its deletion. A copy
with any loan history cannot be withdrawn through the application or deleted
through its restrictive loan foreign key.

`LibrarySettingsSeeder` uses `firstOrCreate` and supplies the approved default
weekday schedule: Monday-Friday, 08:00-13:00 and 14:00-17:00 in the library
timezone. Weekends are closed by default. It leaves the fine restriction
threshold unset and does not create users.

The verified live database has one settings row: timezone `Africa/Nairobi`,
fine restriction disabled, and threshold `NULL`. It has ten enabled operating
intervals across ISO weekdays 1-5 and no weekend rows.

The application timezone remains UTC. Loan durations and late-fee periods are
calculated using local library operating minutes, excluding lunch, weekends,
holidays, and dated closures. Loan, renewal, grace, charge, and reservation
limits are enforced in services; the fine threshold uses unpaid late-fee and
damage balances after payment allocations and blocks checkout only when the
balance is strictly greater than the configured value. No expiry or no-show
behavior is defined.
