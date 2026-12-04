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

## Session 3 route enforcement

- Loan list queries allow `borrowings.view` or limit `borrowings.view_own` to
  the authenticated Member. Checkout and return require `borrowings.create`
  and `borrowings.return`; renewal requires `borrowings.renew`, or
  `borrowings.renew_own` plus ownership of the loan.
- Reservation lists similarly distinguish `reservations.view` from
  `reservations.view_own`. Creation requires both `reservations.create` and
  the authenticated user's actual `Member` role; the Form Request and
  `ReservationService` enforce this independently. Admin's broad permission
  grant alone does not qualify an account to reserve. Allocation remains a
  staff operation using `reservations.update`; cancellation uses
  `reservations.cancel` for staff or `reservations.cancel_own` together with
  an ownership check for Members.
- Charge/payment views require `payments.view` or are constrained to the
  authenticated Member with `payments.view_own`. Only staff with
  `payments.create` can create verified payment records. Member
  `payments.pay_own` is not used to simulate or confirm an online payment;
  no payment-provider integration is present.
- Library settings and operating-calendar reads require `settings.view`;
  writes require `settings.update`.
- Fine restrictions are administrator-configurable and disabled with no
  threshold by default. When enabled, checkout is restricted only if the
  Member's unpaid outstanding late-fee and damage balance exceeds the
  configured threshold; equality is permitted and payment allocations reduce
  that balance.

These checks are enforced by Form Requests, controller query scoping, and the
existing Gate permission integration. Blade conditionals only affect
presentation and are not the authorization boundary.
