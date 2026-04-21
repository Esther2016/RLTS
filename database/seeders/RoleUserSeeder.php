<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleUserSeeder extends Seeder
{
    /**
     * Seed test users for each role to validate throttle behavior.
     */
    public function run(): void
    {
        $users = [
            [
                'name'     => 'Super Admin',
                'email'    => 'admin@rlts.test',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ],
            [
                'name'     => 'Manager User',
                'email'    => 'manager@rlts.test',
                'password' => Hash::make('password'),
                'role'     => 'manager',
            ],
            [
                'name'     => 'Regular User',
                'email'    => 'user@rlts.test',
                'password' => Hash::make('password'),
                'role'     => 'user',
            ],
            [
                'name'     => 'Read Only User',
                'email'    => 'readonly@rlts.test',
                'password' => Hash::make('password'),
                'role'     => 'readonly',
            ],
            [
                'name'     => 'API Client',
                'email'    => 'api@rlts.test',
                'password' => Hash::make('password'),
                'role'     => 'api',
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }

        $this->command->table(
            ['Name', 'Email', 'Role', 'Limit (req/min)'],
            collect($users)->map(function ($u) {
                $limit = config("throttle.roles.{$u['role']}.max_attempts", '?');
                return [$u['name'], $u['email'], $u['role'], $limit];
            })->toArray()
        );

        $this->command->info('✅  Role-based test users seeded successfully.');
    }
}
