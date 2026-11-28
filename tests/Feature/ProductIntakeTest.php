<?php

namespace Tests\Feature;

use App\Models\InventoryCount;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_products_codes_stock_movements_and_lots_without_affecting_cash(): void
    {
        config(['app.name' => 'Mi Tienda']);
        $user = $this->admin();
        $count = InventoryCount::create([
            'reference' => 'INV-DEMO',
            'started_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee('No afectará la caja ni los gastos de la tienda')
            ->assertDontSee('Pagar desde la caja abierta');

        $response = $this->actingAs($user)->post(route('products.store'), [
            'purchase_notes' => 'Factura F001-25',
            'products' => [
                [
                    'code' => '7751234567890',
                    'name' => 'Leche entera',
                    'purchase_price' => 4,
                    'sale_price' => 5.50,
                    'stock' => 5,
                    'batch_number' => 'L-01',
                    'expiry_date' => now()->addMonth()->toDateString(),
                ],
                [
                    'code' => '',
                    'name' => 'Arroz premium',
                    'purchase_price' => 3,
                    'sale_price' => 4.20,
                    'stock' => 5,
                    'batch_number' => 'A-01',
                    'expiry_date' => now()->addYear()->toDateString(),
                ],
            ],
        ]);

        $response->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['code' => '7751234567890', 'stock' => 5]);
        $this->assertDatabaseHas('products', ['code' => '7751234567890', 'sale_price' => 5.50]);
        $generatedProduct = Product::where('name', 'Arroz premium')->firstOrFail();
        $this->assertMatchesRegularExpression('/^MIT-ARR-\d{6}$/', $generatedProduct->code);
        $this->assertDatabaseCount('product_batches', 2);
        $this->assertDatabaseCount('inventory_movements', 2);
        $this->assertSame(10, (int) $count->items()->sum('theoretical_quantity'));
        $this->assertDatabaseCount('cash_box_movements', 0);
        $this->assertStringContainsString('Factura F001-25', InventoryMovement::firstOrFail()->reason);
    }

    public function test_a_purchase_can_be_registered_without_an_open_cash_box(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->from(route('products.create'))->post(route('products.store'), [
            'products' => [[
                'code' => '',
                'name' => 'Producto nuevo',
                'purchase_price' => 5,
                'sale_price' => 7,
                'stock' => 2,
                'expiry_date' => now()->addMonth()->toDateString(),
            ]],
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('inventory_movements', 1);
        $this->assertDatabaseCount('cash_box_movements', 0);
    }

    public function test_it_restocks_an_existing_product_without_requiring_a_batch_or_expiry_date(): void
    {
        $user = $this->admin();
        $product = Product::create([
            'code' => '775000000001',
            'name' => 'Galletas clásicas',
            'description' => 'Paquete pequeño',
            'purchase_price' => 4,
            'sale_price' => 6,
            'stock' => 10,
            'min_stock' => 2,
        ]);

        $this->actingAs($user)->post(route('products.store'), [
            'products' => [[
                'product_id' => $product->id,
                'code' => $product->code,
                'name' => 'Galletas clásicas',
                'description' => 'Presentación actualizada',
                'purchase_price' => 6,
                'sale_price' => 9,
                'stock' => 10,
                'batch_number' => '',
                'expiry_date' => '',
            ]],
        ])->assertRedirect(route('products.index'))->assertSessionHas('success');

        $product->refresh();
        $this->assertSame(20, $product->stock);
        $this->assertSame('5.00', $product->purchase_price);
        $this->assertSame('9.00', $product->sale_price);
        $this->assertSame('Presentación actualizada', $product->description);
        $this->assertDatabaseCount('product_batches', 0);

        $movement = InventoryMovement::sole();
        $this->assertSame(10, $movement->stock_before);
        $this->assertSame(20, $movement->stock_after);
        $this->assertSame('6.00', $movement->unit_cost);
        $this->assertSame('60.00', $movement->total_cost);
        $this->assertDatabaseCount('cash_box_movements', 0);

        $this->actingAs($user)
            ->getJson(route('api.products.intake-search', ['q' => $product->code]))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $product->id,
                'name' => 'Galletas clásicas',
                'description' => 'Presentación actualizada',
                'stock' => 20,
            ]);
    }

    public function test_it_explains_which_product_has_an_invalid_expiry_date(): void
    {
        $user = $this->admin();

        $response = $this->actingAs($user)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'products' => [[
                    'code' => '',
                    'name' => 'Producto vencido',
                    'purchase_price' => 5,
                    'sale_price' => 7,
                    'stock' => 2,
                    'expiry_date' => now()->toDateString(),
                ]],
            ]);

        $response
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors([
                'products.0.expiry_date' => 'La fecha de vencimiento del producto n.º 1 debe ser posterior a hoy.',
            ]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_it_accepts_products_with_future_and_empty_expiry_dates_in_the_same_purchase(): void
    {
        $user = $this->admin();

        $response = $this->actingAs($user)->post(route('products.store'), [
            'products' => [
                [
                    'code' => '',
                    'name' => 'Producto con vencimiento',
                    'purchase_price' => 5,
                    'sale_price' => 7,
                    'stock' => 2,
                    'expiry_date' => now()->addYear()->toDateString(),
                ],
                [
                    'code' => '',
                    'name' => 'Producto sin vencimiento',
                    'purchase_price' => 10,
                    'sale_price' => 14,
                    'stock' => 3,
                    'expiry_date' => '',
                ],
                [
                    'code' => '',
                    'name' => 'Producto con vencimiento lejano',
                    'purchase_price' => 8,
                    'sale_price' => 11,
                    'stock' => 4,
                    'expiry_date' => now()->addYears(2)->toDateString(),
                ],
            ],
        ]);

        $response
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseCount('product_batches', 2);
    }

    public function test_the_intake_form_checks_all_expiry_dates_before_submitting(): void
    {
        $this->actingAs($this->admin())
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee('validateProductExpiries', false)
            ->assertSee('tiene una fecha de vencimiento que no es posterior a hoy');
    }

    public function test_an_administrator_can_open_a_printable_code_128_label(): void
    {
        $user = $this->admin();
        $product = Product::create([
            'code' => 'MIT-ARR-123456',
            'name' => 'Arroz premium',
            'purchase_price' => 3,
            'sale_price' => 3.60,
            'stock' => 10,
            'min_stock' => 2,
        ]);

        $this->actingAs($user)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Código de barras')
            ->assertSee('data-barcode-value="MIT-ARR-123456"', false)
            ->assertSee("format: 'CODE128'", false)
            ->assertSee('Imprimir etiquetas');
    }

    private function admin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
