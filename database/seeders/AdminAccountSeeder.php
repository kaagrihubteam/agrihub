<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('agrihub.admin_email', 'admin@agrihub.local');
        $username = (string) config('agrihub.admin_username', 'agrihubadmin');
        $configuredPassword = config('agrihub.admin_password');

        $admin = User::query()->where('email', $email)->first();

        if ($admin !== null && $admin->role !== 'admin') {
            throw new RuntimeException('The configured Admin email belongs to a non-Admin account; no account was changed.');
        }

        $admin ??= User::query()->where('role', 'admin')->first() ?? new User;

        $usernameQuery = User::query()->where('username', $username);

        if ($admin->exists) {
            $usernameQuery->whereKeyNot($admin->getKey());
        }

        if ($usernameQuery->exists()) {
            throw new RuntimeException('The configured Admin username is already in use; no account was changed.');
        }

        $password = $configuredPassword ?: Str::password(24);

        $admin->fill([
            'name' => 'AgriHub Administrator',
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);
        $admin->save();

        $this->command?->info('Admin account ready.');
        $this->command?->line('Username: '.$username);
        $this->command?->line('Email: '.$email);

        if (! $configuredPassword) {
            $this->command?->line('Generated password: '.$password);
        }
    }
}
