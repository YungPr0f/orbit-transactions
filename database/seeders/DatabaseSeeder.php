<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class DatabaseSeeder extends Seeder
{
    // use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Paul',
        //     'email' => 'paul@orbit.test',
        // ]);

        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);

        $user = User::firstOrCreate(
            ['email' => 'paul@orbit.test'],
            [
                'name' => 'Paul',
                'password' => Hash::make('password'), // change in production
            ]
        );

        // 3. Assign admin role
        $user->assignRole('Admin');
    }
}
