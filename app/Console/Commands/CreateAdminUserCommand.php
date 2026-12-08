<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUserCommand extends Command
{
    protected $signature = 'cms:create-admin
                            {--name= : Full name of the administrator}
                            {--username= : Unique login username}
                            {--email= : Administrator email address}
                            {--password= : Strong password (min 8 characters)}';

    protected $description = 'Securely create or update an administrator account for the Rob Tech World Blog CMS without hardcoding credentials.';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Admin Full Name', 'Robin Singh');
        $username = $this->option('username') ?: $this->ask('Admin Username', 'admin');
        $email = $this->option('email') ?: $this->ask('Admin Email Address', 'robin@robtechworld.com');
        $password = $this->option('password') ?: $this->secret('Admin Password (min 8 characters)');

        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'username' => $username,
                'role' => 'admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $this->info("Administrator account [{$user->email} / @{$user->username}] saved securely.");

        return self::SUCCESS;
    }
}
