# Architecture

The application is a Laravel modular monolith. Laravel's conventional
`app`, `database`, `routes`, and `resources` directories remain the module
boundaries; no extra framework or package layer is introduced.

## Identity and access control

- `User`, `Role`, and `Permission` own the application's RBAC relationships.
- `RoleSeeder` is the canonical, repeatable source for system roles, the
  permission catalogue, and grants. `DatabaseSeeder` does not create user
  accounts.
- `User::hasPermission()` checks grants across assigned roles. A Laravel Gate
  `before` callback integrates that check with `can()` and the `can` route
  middleware.
- Staff sign in through the session-based login form. Login attempts are
  throttled by normalized email and IP address, and sign out invalidates the
  session. Public registration is not available.
- `library:provision-admin` interactively provisions only the first Admin and
  refuses non-interactive use. It prompts for the password rather than
  accepting a command-line password argument.

## Catalogue and physical inventory

- `Author`, `Category`, `Book`, and `BookCopy` expose typed Eloquent
  relationships. `Book` explicitly uses the required `book_author` pivot and
  the conventional `book_category` pivot; both pivots include timestamps.
- Form Requests validate user input and authorize staff writes using the
  existing `books.*`, `authors.*`, `categories.*`, and `copies.*` permissions.
  Public catalogue reads remain available; members do not receive catalogue
  write permissions.
- Controllers handle HTTP input and responses. `BookCatalogService` owns
  transactional book writes and relationship synchronization;
  `BookCopyService` handles copy registration, updates, and guarded withdrawal.
- Catalogue queries eager-load authors and categories, count inventory with
  database queries, and paginate results. Search supports book fields,
  associated author/category names, and copy accession numbers/barcodes.
- Blade pages use a shared layout and reusable flash/error components. View
  permissions only control presentation; route middleware and Form Requests
  enforce authorization on the server.
- Catalogue resources have no delete routes. The database restricts deleting
  books that still have physical copies; pivot rows cascade when a related
  author or category is deleted.

## Circulation, operating calendar, and finance

- `OperatingTimeCalculator` converts between UTC instants and configured
  library operating intervals. Weekly intervals use ISO weekdays; dated
  opening overrides add intervals to weekly hours, overlapping/adjacent
  intervals are merged, holidays close the full date, and closures subtract
  their periods. Calculations respect the configured library timezone without
  changing the application timezone.
- `LoanService` owns transactional checkout, renewal, return, copy-status
  changes, and late/damage charge creation. It locks member/copy/loan rows for
  critical state changes and snapshots the policy/settings used for each loan
  and charge. When enabled with a configured threshold, checkout compares the
  unpaid balance of both current fine types against the threshold in minor
  units and blocks only when the balance is greater.
- `ReservationService` owns the title-level queue, FIFO allocation, copy
  status transitions, cancellation, Member-role eligibility, and Member
  limits. Both the Form Request and service enforce Member eligibility. It
  does not expire reservations or perform automatic allocation.
- `PaymentService` records staff-verified receipts and immutable allocations.
  `ChargeBalance` and `MoneyAmount` keep balance calculations in integer
  minor units; payment retries use a member-scoped idempotency key and request
  hash. The service rejects empty allocation lists independently of request
  validation.
- Session 3 controllers remain thin and use Form Requests for permission
  checks and validation. Own-record routes constrain queries to the
  authenticated Member. Existing RBAC permission names are reused.
- The interface provides loan checkout/renewal/return, reservation queue and
  allocation, charge/payment records, and library schedule/settings forms.
- Physical-copy deletion and withdrawal are blocked after circulation history
  exists. Financial and circulation foreign keys retain historical records.
- `LibrarySettingsSeeder` creates the approved timezone and weekday schedule
  only when defaults are absent. It does not configure a fine threshold or
  create user accounts.

The nine Session 3 migrations have been applied to the live MySQL database.
The default settings seeder has run; the current library schedule and
threshold state are recorded in `docs/IMPLEMENTATION_STATUS.md`.
