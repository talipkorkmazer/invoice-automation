<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin {--email=} {--name=} {--password=}';

    protected $description = 'Create or update the single admin account.';

    public function handle(): int
    {
        $email = (string) ($this->option('email') ?: env('ADMIN_EMAIL'));
        $name = (string) ($this->option('name') ?: env('ADMIN_NAME') ?: 'Admin');

        if (blank($email)) {
            $email = $this->ask('Admin email');
        }

        $password = (string) $this->option('password');

        if (blank($password) && $this->input->isInteractive()) {
            $password = (string) $this->secret('Admin password (leave empty to generate one)');
        }

        $generated = false;

        if (blank($password)) {
            $password = Str::password(20);
            $generated = true;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'must_change_password' => true,
            ],
        );

        $this->info('Admin account ready: '.$user->email);

        if ($generated) {
            $this->warn('One-time password generated. Store it securely and change it after first login: '.$password);
        }

        return self::SUCCESS;
    }
}
