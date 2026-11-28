<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_seller_only_accesses_summary_sales_and_expenses(): void
    {
        $seller = $this->userWithRole('user');

        foreach (['dashboard', 'sales.index', 'expenses.index'] as $route) {
            $this->actingAs($seller)->get(route($route))->assertOk();
        }

        foreach (['cash-boxes.index', 'products.index', 'inventory-counts.index', 'tickets.index', 'reports.sales', 'users.index', 'business.edit', 'audit.index'] as $route) {
            $this->actingAs($seller)->get(route($route))->assertForbidden();
        }
    }

    public function test_an_administrator_accesses_management_modules_but_not_audit(): void
    {
        $admin = $this->userWithRole('admin');

        foreach (['dashboard', 'sales.index', 'expenses.index', 'cash-boxes.index', 'products.index', 'inventory-counts.index', 'tickets.index', 'reports.sales', 'users.index', 'business.edit'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $this->actingAs($admin)->get(route('audit.index'))->assertForbidden();
    }

    public function test_a_superadministrator_accesses_every_module(): void
    {
        $superAdmin = $this->userWithRole('superadmin');

        foreach (['dashboard', 'sales.index', 'expenses.index', 'cash-boxes.index', 'products.index', 'inventory-counts.index', 'tickets.index', 'reports.sales', 'users.index', 'business.edit', 'audit.index'] as $route) {
            $this->actingAs($superAdmin)->get(route($route))->assertOk();
        }
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
