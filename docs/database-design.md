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

Circulation-history tables do not exist yet. Session 3 must define how
historical circulation records affect copy withdrawal or retention.
