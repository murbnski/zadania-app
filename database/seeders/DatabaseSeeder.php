<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The passwords below are public, so these accounts must never exist in production.
        if (app()->isProduction()) {
            $this->command?->warn('Pominięto konta testowe w środowisku produkcyjnym.');

            return;
        }

        User::updateOrCreate(
            ['email' => 'admin@intranet.local'],
            ['name' => 'Administrator', 'password' => 'Admin123!'],
        );

        User::updateOrCreate(
            ['email' => 'user@intranet.local'],
            ['name' => 'Użytkownik', 'password' => 'User123!'],
        );
    }
}
