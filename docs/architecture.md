# Architecture

The application is a Laravel modular monolith. Laravel's conventional `app`,
`database`, `routes`, and `resources` directories remain the module boundaries;
the current foundation adds Eloquent models for users, roles, and permissions
without introducing a package or a second application layer.

## Current foundation

- `User`, `Role`, and `Permission` own their Eloquent relationships.
- `RoleSeeder` is the canonical, repeatable source for system roles, the
  permission catalogue, and role grants. `DatabaseSeeder` delegates to it and
  does not create development accounts.
- `User::hasPermission()` performs the permission lookup. Laravel's Gate
  integrates the lookup with `can()` checks, `Gate::authorize()`, and the
  framework's `can` route middleware.
- Business operations and endpoint workflows are not part of this foundation;
  future features should keep controllers thin and put multi-step operations
  in focused services or actions.

The current application has no user-management, circulation, or catalogue
endpoints yet. Those endpoints must add request validation and apply the
relevant Gate or policy on the server before reading or changing protected
data.
