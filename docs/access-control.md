# Access Control

## Authorization mechanism

Authorization is permission-based and uses Laravel's Gate; no third-party
authorization package is required. Permission names use `resource.action`
notation. For example, `books.update` can be enforced with
`$request->user()->can('books.update')`, `Gate::authorize('books.update')`, or
route middleware such as `can:books.update`.

`User::hasPermission()` checks permissions from every role assigned to that
user. A Gate `before` callback returns an allow result only when the exact
permission is granted, and otherwise leaves the decision to other registered
Gates or policies. There is no implicit role-name bypass; Admin receives all
catalogued permissions through its seeded grants.

The `*_own` permissions describe a self-service action, not an ownership
check by themselves. A future endpoint or policy must also constrain the
requested record to the authenticated user. Hiding controls in a view is not
authorization.

## Seeded role grants

| Role | Grants |
| --- | --- |
| Admin | Every catalogued permission, including account, role, permission, settings, and audit-log administration. |
| Librarian | User lookup; create and update books, authors, categories, and physical copies; operate borrowing, returns, renewals, and reservations; manage fines and record payments; view/export reports; create and view notifications. |
| Member | Browse books, authors, categories, and physical copies; view and renew own borrowings; create, view, and cancel own reservations; view own fines and payments and pay own fines; view and update own notifications. |

Member grants do not include user, role, permission, settings, or audit-log
administration. Librarians do not receive role/permission administration,
fine waivers, payment refunds, or destructive catalogue permissions.

`RoleSeeder` upserts the catalogue in a transaction and synchronizes each
role's grants, so repeated seeding does not duplicate records and restores the
declared least-privilege assignment set. `DatabaseSeeder` seeds only this
system catalogue; development or test accounts belong in separate,
environment-specific seeders or test factories.
