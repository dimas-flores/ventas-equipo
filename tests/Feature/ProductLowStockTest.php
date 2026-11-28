<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductLowStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_opens_a_filtered_low_stock_list(): void
    {
        $admin = $this->admin();
        $lowStock = $this->product('BAJO-001', 'Producto por reponer', 2, 5);
        $healthyStock = $this->product('BIEN-001', 'Producto disponible', 12, 5);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('products.index', ['filter' => 'low_stock']))
            ->assertSee('Ver lista');

        $this->actingAs($admin)
            ->get(route('products.index', ['filter' => 'low_stock']))
            ->assertOk()
            ->assertSee($lowStock->name)
            ->assertDontSee($healthyStock->name)
            ->assertSee('Exportar bajo stock')
            ->assertSee('Faltante');
    }

    public function test_an_administrator_exports_the_low_stock_list_as_pdf(): void
    {
        $admin = $this->admin();
        $this->product('BAJO-002', 'Producto crítico', 0, 4);

        $response = $this->actingAs($admin)->get(route('products.low-stock.pdf'));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_products_can_be_searched_and_filtered_by_price_and_stock(): void
    {
        $admin = $this->admin();
        $cheap = $this->product('ECON-001', 'Producto económico', 10, 2);
        $expensive = $this->product('CARO-001', 'Producto premium', 0, 2);
        $expensive->update(['sale_price' => 40]);

        $this->actingAs($admin)
            ->get(route('products.index', [
                'search' => 'premium',
                'filter' => 'out_of_stock',
                'min_price' => 30,
                'max_price' => 50,
                'sort' => 'price_desc',
            ]))
            ->assertOk()
            ->assertSee($expensive->name)
            ->assertDontSee($cheap->name)
            ->assertSee('Disponibilidad')
            ->assertSee('Precio desde')
            ->assertSee('Precio hasta');
    }

    private function product(string $code, string $name, int $stock, int $minStock): Product
    {
        return Product::create([
            'code' => $code,
            'name' => $name,
            'purchase_price' => 5,
            'sale_price' => 8,
            'stock' => $stock,
            'min_stock' => $minStock,
        ]);
    }

    private function admin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
