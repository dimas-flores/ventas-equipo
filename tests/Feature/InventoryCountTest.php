<?php

namespace Tests\Feature;

use App\Models\InventoryCount;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_count_preserves_stock_changes_after_the_snapshot(): void
    {
        $admin = $this->admin();
        $product = $this->product(stock: 10);
        $count = InventoryCount::create([
            'reference' => 'INV-TEST-1',
            'started_by' => $admin->id,
        ]);
        $item = $count->items()->create([
            'product_id' => $product->id,
            'theoretical_quantity' => 10,
            'counted_quantity' => 9,
        ]);

        $product->update(['stock' => 8]);

        $this->actingAs($admin)
            ->post(route('inventory-counts.complete', $count))
            ->assertRedirect(route('inventory-counts.show', $count));

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(-1, $item->fresh()->difference);
        $this->assertSame('completed', $count->fresh()->status);
    }

    public function test_a_completed_count_cannot_be_changed_by_a_stale_update(): void
    {
        $admin = $this->admin();
        $product = $this->product();
        $count = InventoryCount::create([
            'reference' => 'INV-TEST-2',
            'status' => 'completed',
            'started_by' => $admin->id,
            'completed_by' => $admin->id,
            'completed_at' => now(),
        ]);
        $item = $count->items()->create([
            'product_id' => $product->id,
            'theoretical_quantity' => 10,
            'counted_quantity' => 10,
            'difference' => 0,
        ]);

        $this->actingAs($admin)
            ->put(route('inventory-counts.update', $count), [
                'items' => [
                    $item->id => ['counted_quantity' => 3],
                ],
            ])
            ->assertRedirect(route('inventory-counts.show', $count))
            ->assertSessionHas('error');

        $this->assertSame(10, $item->fresh()->counted_quantity);
    }

    public function test_count_form_renders_the_quantity_field_without_template_text(): void
    {
        $admin = $this->admin();
        $product = $this->product();
        $count = InventoryCount::create([
            'reference' => 'INV-TEST-3',
            'started_by' => $admin->id,
        ]);
        $item = $count->items()->create([
            'product_id' => $product->id,
            'theoretical_quantity' => 10,
        ]);

        $this->actingAs($admin)
            ->get(route('inventory-counts.edit', $count))
            ->assertOk()
            ->assertSee('name="items['.$item->id.'][counted_quantity]"', false)
            ->assertDontSee('$errors->get', false);
    }

    private function admin(): User
    {
        $role = Role::create(['name' => 'admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function product(int $stock = 10): Product
    {
        return Product::create([
            'code' => 'TEST-'.fake()->unique()->numerify('####'),
            'name' => 'Producto de prueba',
            'purchase_price' => 10,
            'sale_price' => 12,
            'stock' => $stock,
            'min_stock' => 1,
        ]);
    }
}
