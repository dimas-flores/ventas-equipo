<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_sees_management_navigation(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Resumen general')
            ->assertSee('name="session-keep-alive-mode" content="activity"', false)
            ->assertSee('Inventario físico')
            ->assertSee('Personal')
            ->assertSee('Mi empresa')
            ->assertSee('Productos')
            ->assertSee('Etiquetas')
            ->assertDontSee('Auditoría')
            ->assertSee('Agregar producto')
            ->assertSee('Ver productos')
            ->assertDontSee('>Bajo stock</a>', false)
            ->assertSee('Resumen desde')
            ->assertSee('Ventas del periodo')
            ->assertSee('Utilidad bruta')
            ->assertSee('Gastos del periodo');
    }

    public function test_a_seller_sees_a_reduced_operational_dashboard(): void
    {
        $seller = $this->userWithRole('user');

        $this->actingAs($seller)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel de ventas')
            ->assertSee('name="session-keep-alive-mode" content="continuous"', false)
            ->assertSee('Resumen de ventas')
            ->assertSee('Mis ventas')
            ->assertSee('Gastos')
            ->assertSee('Vender')
            ->assertSee('Mis gastos del periodo')
            ->assertSee('href="'.route('sales.create').'"', false)
            ->assertDontSee('Caja')
            ->assertDontSee('Agregar producto')
            ->assertDontSee('Bajo stock')
            ->assertDontSee('Inventario físico')
            ->assertDontSee('Personal')
            ->assertDontSee('Mi empresa')
            ->assertDontSee('Etiquetas');

        $this->actingAs($seller)
            ->get(route('products.index'))
            ->assertForbidden();

        $this->actingAs($seller)->get(route('products.create'))->assertForbidden();
        $this->actingAs($seller)->get(route('tickets.index'))->assertForbidden();
    }

    public function test_an_administrator_has_inventory_actions_and_seller_context_is_hidden(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Ingresar compra')
            ->assertSee('Costo')
            ->assertDontSee('>Etiqueta<', false);

        $this->actingAs($admin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Vendedor');
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
