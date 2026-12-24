<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) config('teltonika.admin_password', '');
        if ($password === '' && User::query()->doesntExist()) {
            throw new \RuntimeException('GATEWAY_ADMIN_PASSWORD nije podešen u .env fajlu.');
        }

        if ($password === '') {
            return;
        }

        // Kreira podrazumevanog admin korisnika samo ako još ne postoji (ne gazi promenjenu lozinku).
        User::firstOrCreate(
            ['email' => config('teltonika.admin_email')],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
            ],
        );
    }
}
