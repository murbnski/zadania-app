<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestUsersSeeder extends Seeder
{
    private const COUNT = 100;

    private const POSITIONS = [
        'Księgowa', 'Specjalista ds. marketingu', 'Handlowiec', 'Programista',
        'Grafik', 'Kierownik projektu', 'Specjalista ds. HR', null,
    ];

    /**
     * Fill the user list with sample people. Running it again adds only missing accounts.
     */
    public function run(): void
    {
        $emails = array_map(
            fn (int $number) => sprintf('test%03d@intranet.local', $number),
            range(1, self::COUNT),
        );

        $existing = User::whereIn('email', $emails)->pluck('email')->all();

        foreach (array_diff($emails, $existing) as $email) {
            $isFemale = fake()->boolean();

            User::factory()->create([
                'first_name' => $isFemale ? fake()->firstNameFemale() : fake()->firstNameMale(),
                'last_name' => $isFemale ? fake()->lastNameFemale() : fake()->lastNameMale(),
                'email' => $email,
                'phone' => fake()->numerify('+48 6## ### ###'),
                'position' => fake()->randomElement(self::POSITIONS),
                'is_active' => fake()->boolean(85),
            ]);
        }

        Permission::where(['module' => 'guide', 'action' => 'view'])->sole()
            ->users()->syncWithoutDetaching(User::whereIn('email', $emails)->pluck('id'));
    }
}
