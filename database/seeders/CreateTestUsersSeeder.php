<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreateTestUsersSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::firstOrNew(['name' => 'admin']);
        $admin->email ??= 'admin@test.com';
        $admin->password = Hash::make('admin');
        $admin->email_verified_at = now();
        $admin->save();

        if (! $admin->hasRole('admin')) {
            $admin->assignRole('admin');
        }
        $this->command->info('Admin user created: admin/admin');

        // Create regular user
        $user = User::firstOrNew(['name' => 'user']);
        $user->email ??= 'user@test.com';
        $user->password = Hash::make('user');
        $user->email_verified_at = now();
        $user->save();

        if (! $user->hasRole('user')) {
            $user->assignRole('user');
        }
        $this->command->info('Regular user created: user/user');
    }
}
