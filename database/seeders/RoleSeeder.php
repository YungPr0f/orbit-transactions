<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create or get admin role
        $adminRole = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'sanctum', // or 'web' depending on your setup
        ]);

        // Assign all permissions
        $adminRole->syncPermissions(Permission::all());
    }
}
