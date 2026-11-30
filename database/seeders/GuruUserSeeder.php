<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class GuruUserSeeder extends Seeder
{
    public function run(): void
    {
        $guru = Guru::orderBy('id_guru')->first();
        $password = config('accounts.guru_password');

        if (! $guru) {
            throw new RuntimeException('Seed data Master Guru before creating the guru login.');
        }

        if (! $guru->email || ! $password) {
            throw new RuntimeException('Set GURU_DEFAULT_PASSWORD in the .env file before seeding the guru account.');
        }

        $user = User::where('id_guru', $guru->id_guru)->first();
        if ($user) {
            if ($user->role !== 'guru') {
                throw new RuntimeException('The selected guru is already linked to a non-guru account.');
            }

            return;
        }

        $existingEmail = User::where('email', $guru->email)->first();
        if ($existingEmail) {
            throw new RuntimeException('The selected guru email is already used by another login account.');
        }

        User::create([
            'name' => $guru->nama,
            'email' => $guru->email,
            'password' => $password,
            'role' => 'guru',
            'id_guru' => $guru->id_guru,
        ]);
    }
}
