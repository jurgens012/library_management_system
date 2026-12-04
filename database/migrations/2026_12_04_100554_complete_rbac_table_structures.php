<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private const TABLES = [
        'roles',
        'permissions',
        'role_user',
        'permission_role',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->guardAgainstExistingRows();

        Schema::table('roles', function (Blueprint $table): void {
            $table->string('name', 50)->unique();
            $table->text('description')->nullable();
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
        });

        Schema::table('role_user', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['role_id', 'user_id']);
        });

        Schema::table('permission_role', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->unique(['permission_id', 'role_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->guardAgainstExistingRows();

        Schema::table('permission_role', function (Blueprint $table): void {
            $table->dropForeign('permission_role_permission_id_foreign');
            $table->dropForeign('permission_role_role_id_foreign');
            $table->dropUnique('permission_role_permission_id_role_id_unique');
            $table->dropColumn(['permission_id', 'role_id']);
        });

        Schema::table('role_user', function (Blueprint $table): void {
            $table->dropForeign('role_user_role_id_foreign');
            $table->dropForeign('role_user_user_id_foreign');
            $table->dropUnique('role_user_role_id_user_id_unique');
            $table->dropColumn(['role_id', 'user_id']);
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropUnique('permissions_name_unique');
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique('roles_name_unique');
            $table->dropColumn(['name', 'description']);
        });
    }

    private function guardAgainstExistingRows(): void
    {
        foreach (self::TABLES as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException(
                    "The RBAC schema correction cannot proceed or be reversed because [{$table}] contains records."
                );
            }
        }
    }
};
