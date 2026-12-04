<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProvisionFirstAdmin extends Command
{
    protected $signature = 'library:provision-admin';

    protected $description = 'Interactively create the first Admin account.';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->components->error('This command requires an interactive terminal so passwords are not passed as command arguments.');

            return self::FAILURE;
        }

        $adminRole = Role::query()->where('name', 'Admin')->first();

        if ($adminRole === null) {
            $this->components->error('The Admin role is missing. Run the system role seeder first.');

            return self::FAILURE;
        }

        if ($this->hasAdminAccount($adminRole->id)) {
            $this->components->error('An Admin account already exists.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Admin name'));
        $email = mb_strtolower(trim((string) $this->ask('Admin email')));
        $password = (string) $this->secret('Password (at least 12 characters)');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12', 'max:72'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        if (! hash_equals($password, $passwordConfirmation)) {
            $this->components->error('The password confirmation does not match.');

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($adminRole, $name, $email, $password): bool {
            $adminRole = Role::query()
                ->whereKey($adminRole->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->hasAdminAccount($adminRole->id)) {
                return false;
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $adminRole->users()->attach($user->id);

            return true;
        });

        if (! $created) {
            $this->components->error('An Admin account already exists.');

            return self::FAILURE;
        }

        $this->components->info("Admin account created for {$email}.");

        return self::SUCCESS;
    }

    private function hasAdminAccount(int $roleId): bool
    {
        return User::query()
            ->whereHas('roles', static fn (Builder $query): Builder => $query->whereKey($roleId))
            ->exists();
    }
}
