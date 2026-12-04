<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('roles can be created with their catalog fields', function () {
    $role = Role::create([
        'name' => 'Assistant',
        'description' => 'Library assistant role.',
    ]);

    $this->assertModelExists($role);
    $this->assertDatabaseHas('roles', [
        'name' => 'Assistant',
        'description' => 'Library assistant role.',
    ]);
});

test('permissions can be created with their catalog fields', function () {
    $permission = Permission::create([
        'name' => 'books.view',
        'description' => 'View books.',
    ]);

    $this->assertModelExists($permission);
    $this->assertDatabaseHas('permissions', [
        'name' => 'books.view',
        'description' => 'View books.',
    ]);
});

test('role names are unique', function () {
    Role::create(['name' => 'Member']);

    $this->expectException(QueryException::class);

    Role::create(['name' => 'Member']);
});

test('permission names are unique', function () {
    Permission::create(['name' => 'books.view']);

    $this->expectException(QueryException::class);

    Permission::create(['name' => 'books.view']);
});

test('users can be assigned roles through the timestamped pivot', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'Member']);

    $user->roles()->attach($role->id);

    $pivot = $user->roles()->firstOrFail()->pivot;

    expect($pivot->created_at)->not->toBeNull()
        ->and($pivot->updated_at)->not->toBeNull();
});

test('roles can be assigned permissions through the timestamped pivot', function () {
    $role = Role::create(['name' => 'Librarian']);
    $permission = Permission::create(['name' => 'books.view']);

    $role->permissions()->attach($permission->id);

    $pivot = $role->permissions()->firstOrFail()->pivot;

    expect($pivot->created_at)->not->toBeNull()
        ->and($pivot->updated_at)->not->toBeNull();
});

test('duplicate user-role assignments are rejected by the database', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'Member']);
    $role->users()->attach($user->id);

    $this->expectException(QueryException::class);

    $role->users()->attach($user->id);
});

test('duplicate role-permission assignments are rejected by the database', function () {
    $role = Role::create(['name' => 'Librarian']);
    $permission = Permission::create(['name' => 'books.view']);
    $role->permissions()->attach($permission->id);

    $this->expectException(QueryException::class);

    $role->permissions()->attach($permission->id);
});

test('users can check permissions granted through any assigned role', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'Librarian']);
    $permission = Permission::create(['name' => 'books.view']);
    $role->permissions()->attach($permission->id);
    $user->roles()->attach($role->id);

    expect($user->hasPermission('books.view'))->toBeTrue()
        ->and($user->hasPermission('books.delete'))->toBeFalse();
});

test('the permission gate forbids an authenticated user without the required permission', function () {
    Route::middleware(['auth', 'can:users.delete'])
        ->get('/_tests/access-control', static fn () => response()->noContent());

    $user = User::factory()->create();
    $role = Role::create(['name' => 'Member']);
    $user->roles()->attach($role->id);

    $this->actingAs($user)
        ->get('/_tests/access-control')
        ->assertForbidden();

    $permission = Permission::create(['name' => 'users.delete']);
    $role->permissions()->attach($permission->id);

    $this->actingAs($user)
        ->get('/_tests/access-control')
        ->assertNoContent();
});

test('system roles and permissions seed repeatably with least-privilege grants', function () {
    $seeder = app(RoleSeeder::class);
    $seeder->run();
    $permissionCount = Permission::query()->count();
    $permissionAssignmentCount = DB::table('permission_role')->count();

    $seeder->run();

    expect(Role::query()->count())->toBe(3)
        ->and(Permission::query()->count())->toBe($permissionCount)
        ->and(DB::table('permission_role')->count())->toBe($permissionAssignmentCount);

    $admin = Role::query()->with('permissions')->where('name', 'Admin')->firstOrFail();
    $librarian = Role::query()->with('permissions')->where('name', 'Librarian')->firstOrFail();
    $member = Role::query()->with('permissions')->where('name', 'Member')->firstOrFail();

    expect($admin->permissions)->toHaveCount($permissionCount)
        ->and($librarian->permissions->pluck('name')->all())->toContain('borrowings.return')
        ->and($member->permissions->pluck('name')->all())->toContain('borrowings.renew_own')
        ->and($member->permissions->pluck('name')->all())->not->toContain('roles.update');

    $this->seed();

    expect(User::query()->count())->toBe(0);
});

test('deleting users and roles cascades only their pivot records', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'Member']);
    $permission = Permission::create(['name' => 'books.view']);
    $role->users()->attach($user->id);
    $role->permissions()->attach($permission->id);

    $user->delete();

    $this->assertDatabaseMissing('role_user', [
        'role_id' => $role->id,
        'user_id' => $user->id,
    ]);
    $this->assertModelExists($role);

    $otherUser = User::factory()->create();
    $role->users()->attach($otherUser->id);
    $role->delete();

    $this->assertDatabaseMissing('role_user', [
        'role_id' => $role->id,
        'user_id' => $otherUser->id,
    ]);
    $this->assertDatabaseMissing('permission_role', [
        'permission_id' => $permission->id,
        'role_id' => $role->id,
    ]);
    $this->assertModelExists($permission);

    $otherRole = Role::create(['name' => 'Assistant']);
    $otherRole->permissions()->attach($permission->id);
    $permission->delete();

    $this->assertDatabaseMissing('permission_role', [
        'permission_id' => $permission->id,
        'role_id' => $otherRole->id,
    ]);
    $this->assertModelExists($otherRole);
});

test('RBAC tables include the required attributes and relationship keys', function () {
    expect(Schema::hasColumns('roles', ['id', 'name', 'description', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('permissions', ['id', 'name', 'description', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('role_user', ['id', 'role_id', 'user_id', 'created_at', 'updated_at']))->toBeTrue()
        ->and(Schema::hasColumns('permission_role', ['id', 'permission_id', 'role_id', 'created_at', 'updated_at']))->toBeTrue();
});
