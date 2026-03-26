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

        // Create delivery role
        $deliveryRole = Role::firstOrCreate(
            ['name' => 'delivery'],
            ['description' => 'Delivery role']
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

        // Create delivery users
        User::firstOrCreate(
            ['email' => 'delivery1@magawb.com'],
            [
                'name' => 'Delivery User 1',
                'password' => bcrypt('12345'),
                'role_id' => $deliveryRole->id,
            ]
        );

        User::firstOrCreate(
            ['email' => 'delivery2@magawb.com'],
            [
                'name' => 'Delivery User 2',
                'password' => bcrypt('12345'),
                'role_id' => $deliveryRole->id,
            ]
        );
    }
}
