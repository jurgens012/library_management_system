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

## Scope boundary

New copies start with `available` status. This session implements no
borrowing, return, reservation, renewal, fine, or payment transitions.
Withdrawal is permitted only while a copy's current status is `available`.
Circulation-history retention checks must be integrated when Session 3 adds
those records.
