<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // Demo account so the app is usable out of the box. The model's 'hashed'
    // cast hashes the password; idempotent via the unique email.
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@email.com'],
            ['name' => 'demo user', 'password' => 'demo'],
        );
    }
}
