<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SiswaUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('accounts.siswa_name');
        $email = config('accounts.siswa_email');
        $password = config('accounts.siswa_password');

        if (! $name || ! $email || ! $password) {
            throw new RuntimeException('Set SISWA_NAME, SISWA_EMAIL, and SISWA_DEFAULT_PASSWORD in the .env file before seeding the student account.');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password, 'role' => 'siswa'],
        );

        if ($user->role !== 'siswa') {
            throw new RuntimeException('The configured student email is already used by a non-student account.');
        }
    }
}
