<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'campusvote:create-admin
                            {--name= : Full name of the administrator}
                            {--email= : Institutional email address}
                            {--password= : Password (if omitted, prompts securely)}';

    protected $description = 'Create an administrator account for CampusVote';

    public function handle(): int
    {
        if (User::query()->where('role', User::ROLE_ADMIN)->exists() && ! $this->option('email')) {
            $this->warn('An administrator already exists. Sign in through CampusVote.');

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: $this->ask('Administrator full name');
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Administrator email'))));
        $password = $this->option('password') ?: $this->secret('Administrator password (6 to 10 characters)');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:10'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User([
            'name' => trim((string) $name),
            'email' => $email,
            'password' => $password,
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->is_approved = true;
        $admin->email_verified_at = now();
        $admin->save();

        AuditLog::record(
            null,
            'admin.created',
            "Created admin account #{$admin->id}",
            User::class,
            $admin->id,
            ['email' => $admin->email]
        );

        $this->info("Admin account created for {$admin->email}.");

        return self::SUCCESS;
    }
}
