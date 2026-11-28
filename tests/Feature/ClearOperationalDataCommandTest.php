<?php

namespace Tests\Feature;

use App\Models\CashBox;
use App\Models\CashBoxMovement;
use App\Models\Customer;
use App\Models\InventoryCount;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClearOperationalDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_clears_operational_data_and_preserves_users(): void
    {
        $records = $this->operationalRecords();

        $this->artisan('app:clear-operational-data')
            ->expectsConfirmation('¿Deseas continuar con la limpieza?', 'yes')
            ->expectsQuestion('Escribe LIMPIAR para confirmar', 'LIMPIAR')
            ->expectsOutputToContain('Datos operativos eliminados correctamente')
            ->assertSuccessful();

        foreach (array_keys($records['tables']) as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $this->assertDatabaseHas('users', ['id' => $records['user_id']]);
    }

    public function test_it_does_not_delete_data_without_the_exact_confirmation(): void
    {
        $this->operationalRecords();

        $this->artisan('app:clear-operational-data')
            ->expectsConfirmation('¿Deseas continuar con la limpieza?', 'yes')
            ->expectsQuestion('Escribe LIMPIAR para confirmar', 'limpiar')
            ->expectsOutputToContain('La confirmación no coincide')
            ->assertFailed();

        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('cash_boxes', 1);
    }

    /** @return array{tables: array<string, int>, user_id: int} */
    private function operationalRecords(): array
    {
        $user = User::factory()->create();
        $product = Product::create([
            'code' => 'RESET-001',
            'name' => 'Producto temporal',
            'purchase_price' => 5,
            'sale_price' => 8,
            'stock' => 2,
            'min_stock' => 1,
        ]);
        $customer = Customer::create(['name' => 'Cliente temporal', 'document_id' => '87654321']);
        $sale = Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'sale_date' => today(),
            'total' => 8,
            'tax' => 1.22,
            'status' => 'completed',
        ]);
        DB::table('sale_details')->insert([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 8,
            'subtotal' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cashBox = CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => 20,
            'status' => 'open',
        ]);
        CashBoxMovement::create([
            'cash_box_id' => $cashBox->id,
            'user_id' => $user->id,
            'type' => 'exit',
            'amount' => 2,
            'concept' => 'Otros',
        ]);
        $inventoryCount = InventoryCount::create([
            'reference' => 'INV-RESET-001',
            'started_by' => $user->id,
        ]);
        $inventoryCount->items()->create([
            'product_id' => $product->id,
            'theoretical_quantity' => 2,
        ]);
        InventoryMovement::create([
            'product_id' => $product->id,
            'inventory_count_id' => $inventoryCount->id,
            'user_id' => $user->id,
            'type' => 'purchase_entry',
            'quantity_change' => 2,
            'stock_before' => 0,
            'stock_after' => 2,
        ]);
        $product->batches()->create([
            'batch_number' => 'LOTE-RESET',
            'quantity' => 2,
            'expiry_date' => null,
        ]);

        return [
            'tables' => [
                'cash_box_movements' => 1,
                'sale_details' => 1,
                'sales' => 1,
                'cash_boxes' => 1,
                'inventory_movements' => 1,
                'inventory_count_items' => 1,
                'inventory_counts' => 1,
                'product_batches' => 1,
                'products' => 1,
                'customers' => 1,
            ],
            'user_id' => $user->id,
        ];
    }
}
