<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Permission;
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

        $admin = User::updateOrCreate(
            ['email' => 'admin@intranet.local'],
            [
                'first_name' => 'Anna',
                'last_name' => 'Nowak',
                'password' => 'Admin123!',
                'position' => 'Administrator systemu',
                'role' => Role::Admin,
                'is_active' => true,
            ],
        );

        $user = User::updateOrCreate(
            ['email' => 'user@intranet.local'],
            [
                'first_name' => 'Jan',
                'last_name' => 'Kowalski',
                'password' => 'User123!',
                'role' => Role::User,
                'is_active' => true,
            ],
        );

        $admin->permissions()->sync(Permission::all());
        $user->permissions()->sync(Permission::where(['module' => 'guide', 'action' => 'view'])->get());

        $this->call([TestUsersSeeder::class, GuideSeeder::class]);
    }
}
