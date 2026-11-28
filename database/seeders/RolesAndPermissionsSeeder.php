<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $userRole = Role::firstOrCreate(['name' => 'user']);

        // Create permissions
        $permissions = [
            'view sales',
            'create sales',
            'edit sales',
            'delete sales',
            'view products',
            'create products',
            'edit products',
            'delete products',
            'view cash-boxes',
            'create cash-boxes',
            'edit cash-boxes',
            'delete cash-boxes',
            ...array_map(fn ($module) => 'access '.$module, array_keys(User::MODULE_LABELS)),
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Assign permissions to roles
        $adminRole->syncPermissions(Permission::where('name', '!=', 'access audit')->get());
        $superAdminRole->syncPermissions(Permission::all());
        $userRole->syncPermissions([
            'access dashboard',
            'access sales',
            'access expenses',
            'view sales',
            'create sales',
        ]);

        $this->command->info('Roles and permissions seeded successfully!');
    }
}
