<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {email} {name=Admin}';
    protected $description = 'Create (or promote) an administrator account';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $password = $this->secret('Password (min 10 chars)');
        if (strlen((string) $password) < 10) {
            $this->error('Password too short.');
            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->exists ? $user->name : $this->argument('name');
        $user->password = $password;
        $user->role = 'admin';
        $user->save();

        $this->info("Admin ready: $email");
        return self::SUCCESS;
    }
}
