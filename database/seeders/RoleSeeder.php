<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'users.view' => 'View user accounts.',
            'users.create' => 'Create user accounts.',
            'users.update' => 'Update user accounts.',
            'users.delete' => 'Delete user accounts.',
            'roles.view' => 'View roles.',
            'roles.create' => 'Create roles.',
            'roles.update' => 'Update roles.',
            'roles.delete' => 'Delete roles.',
            'permissions.view' => 'View permissions.',
            'permissions.create' => 'Create permissions.',
            'permissions.update' => 'Update permissions.',
            'permissions.delete' => 'Delete permissions.',
            'books.view' => 'View books.',
            'books.create' => 'Create books.',
            'books.update' => 'Update books.',
            'books.delete' => 'Delete books.',
            'authors.view' => 'View authors.',
            'authors.create' => 'Create authors.',
            'authors.update' => 'Update authors.',
            'authors.delete' => 'Delete authors.',
            'categories.view' => 'View categories.',
            'categories.create' => 'Create categories.',
            'categories.update' => 'Update categories.',
            'categories.delete' => 'Delete categories.',
            'copies.view' => 'View physical copies.',
            'copies.create' => 'Register physical copies.',
            'copies.update' => 'Update physical copies.',
            'copies.delete' => 'Delete physical copies.',
            'borrowings.view' => 'View all borrowings.',
            'borrowings.create' => 'Create borrowing records.',
            'borrowings.return' => 'Record returned items.',
            'borrowings.renew' => 'Renew borrowing records.',
            'borrowings.view_own' => "View the current user's borrowing records.",
            'borrowings.renew_own' => "Renew the current user's borrowing records.",
            'reservations.view' => 'View all reservations.',
            'reservations.create' => 'Create reservations.',
            'reservations.update' => 'Update reservations.',
            'reservations.cancel' => 'Cancel reservations.',
            'reservations.view_own' => "View the current user's reservations.",
            'reservations.cancel_own' => "Cancel the current user's reservations.",
            'fines.view' => 'View all fines.',
            'fines.create' => 'Create fines.',
            'fines.update' => 'Update fines.',
            'fines.waive' => 'Waive fines.',
            'fines.view_own' => "View the current user's fines.",
            'payments.view' => 'View all payments.',
            'payments.create' => 'Record payments.',
            'payments.refund' => 'Refund payments.',
            'payments.view_own' => "View the current user's payments.",
            'payments.pay_own' => "Pay the current user's fines.",
            'reports.view' => 'View library reports.',
            'reports.export' => 'Export library reports.',
            'settings.view' => 'View library settings.',
            'settings.update' => 'Update library settings.',
            'audit_logs.view' => 'View audit logs.',
            'notifications.view' => 'View all notifications.',
            'notifications.create' => 'Create notifications.',
            'notifications.update' => 'Update notifications.',
            'notifications.delete' => 'Delete notifications.',
            'notifications.view_own' => "View the current user's notifications.",
            'notifications.update_own' => "Update the current user's notifications.",
        ];

        $roleDefinitions = [
            [
                'name' => 'Admin',
                'description' => 'Full system administration access.',
            ],
            [
                'name' => 'Librarian',
                'description' => 'Library operations and circulation management.',
            ],
            [
                'name' => 'Member',
                'description' => 'Registered library member access.',
            ],
        ];

        $rolePermissions = [
            'Admin' => array_keys($permissions),
            'Librarian' => [
                'users.view',
                'books.view',
                'books.create',
                'books.update',
                'authors.view',
                'authors.create',
                'authors.update',
                'categories.view',
                'categories.create',
                'categories.update',
                'copies.view',
                'copies.create',
                'copies.update',
                'borrowings.view',
                'borrowings.create',
                'borrowings.return',
                'borrowings.renew',
                'reservations.view',
                'reservations.update',
                'reservations.cancel',
                'fines.view',
                'fines.create',
                'fines.update',
                'payments.view',
                'payments.create',
                'reports.view',
                'reports.export',
                'notifications.view',
                'notifications.create',
            ],
            'Member' => [
                'books.view',
                'authors.view',
                'categories.view',
                'copies.view',
                'borrowings.view_own',
                'borrowings.renew_own',
                'reservations.create',
                'reservations.view_own',
                'reservations.cancel_own',
                'fines.view_own',
                'payments.view_own',
                'payments.pay_own',
                'notifications.view_own',
                'notifications.update_own',
            ],
        ];

        DB::transaction(function () use ($permissions, $roleDefinitions, $rolePermissions): void {
            foreach ($roleDefinitions as $definition) {
                $roles[$definition['name']] = Role::updateOrCreate(
                    ['name' => $definition['name']],
                    ['description' => $definition['description']],
                );
            }

            foreach ($permissions as $name => $description) {
                Permission::updateOrCreate(
                    ['name' => $name],
                    ['description' => $description],
                );
            }

            foreach ($rolePermissions as $roleName => $permissionNames) {
                $permissionIds = Permission::query()
                    ->whereIn('name', $permissionNames)
                    ->pluck('id')
                    ->all();

                $roles[$roleName]->permissions()->sync($permissionIds);
            }
        });
    }
}
