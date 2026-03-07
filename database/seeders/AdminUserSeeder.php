<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin role
        $adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['description' => 'Administrator role']
        );

        // Create admin user
        User::firstOrCreate(
            ['email' => 'admin@magawb.com'],
            [
                'name' => 'admin',
                'password' => bcrypt('12345'),
                'role_id' => $adminRole->id,
            ]
        );
    }
}
