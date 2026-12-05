<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create {name?} {email?} {password?}';

    protected $description = 'Create the initial blog admin account (prompts for anything not passed as an argument)';

    public function handle(): int
    {
        $name = $this->argument('name') ?: $this->ask('Admin name', 'Administrator');
        $email = $this->argument('email') ?: $this->ask('Admin email');
        $password = $this->argument('password') ?: $this->secret('Admin password (min. 8 characters)');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please provide a valid email address.');

            return self::FAILURE;
        }
        if (! $password || strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->exists()) {
            $this->error("An account with email {$email} already exists.");

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'username' => Str::slug(Str::before($email, '@')) ?: null,
            'password' => Hash::make($password),
        ]);

        $this->info("Admin account created: {$user->email}");
        $this->line('Log in at: '.url('/admin/login'));

        return self::SUCCESS;
    }
}
