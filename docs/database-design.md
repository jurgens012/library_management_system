# Database Design

The configured application database is MySQL. The initial RBAC migrations
created `roles`, `permissions`, `role_user`, and `permission_role` with only
surrogate `id` and timestamp columns. Those migrations are recorded as
applied and are intentionally unchanged.

The pending `complete_rbac_table_structures` migration corrects the tables in
place. It first refuses to run if any of the four incomplete tables contains
records, rather than inventing values or overwriting data. The live database
was inspected before the correction and those tables contained no records.

## Tables

- `roles`: auto-incrementing `id`, unique `name` (50 characters), nullable
  `description`, and timestamps.
- `permissions`: auto-incrementing `id`, unique `name` (100 characters),
  nullable `description`, and timestamps.
- `role_user`: retained surrogate `id`, `role_id`, `user_id`, timestamps,
  cascading foreign keys, and a unique `(role_id, user_id)` constraint.
- `permission_role`: retained surrogate `id`, `permission_id`, `role_id`,
  timestamps, cascading foreign keys, and a unique
  `(permission_id, role_id)` constraint.

Foreign-key columns use Laravel's unsigned big integer `foreignId` type to
match the `id` columns on `users`, `roles`, and `permissions`. The existing
pivot `id` columns are retained.

`User::roles`, `Role::users`, and `Role::permissions` / `Permission::roles`
use Laravel's conventional `role_user` and `permission_role` pivot tables and
include pivot timestamps. The correction's rollback refuses to remove the
catalogue or assignments once records exist; use a forward migration to
change populated RBAC schema safely.

## Migration history inspection

Before correction, the four create migrations appeared as applied, while the
corrective migration was pending. The database audit found the four RBAC
tables empty and confirmed the expected original surrogate keys and
timestamps. No existing records were removed to apply the correction.
