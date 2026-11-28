<?php

namespace Tests\Feature;

use App\Models\CashBox;
use App\Models\CashBoxMovement;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_sale_cannot_be_created_without_an_open_cash_box(): void
    {
        $user = $this->seller();
        $product = $this->product();

        $this->actingAs($user)
            ->post(route('sales.store'), [
                'customer_dni' => '12345678',
                'customer_name' => 'Cliente',
                'payment_method' => 'cash',
                'cash_received' => 12,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 12,
                ]],
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_a_seller_registers_sales_in_the_cash_box_opened_by_an_administrator(): void
    {
        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $seller = $this->seller();
        $product = $this->product();
        $cashBox = CashBox::create([
            'user_id' => $admin->id,
            'opening_date' => now(),
            'opening_balance' => 100,
            'total_entries' => 0,
            'total_exits' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($seller)
            ->post(route('sales.store'), [
                'payment_method' => 'cash',
                'cash_received' => 20,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 12,
                ]],
            ])
            ->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $movement = CashBoxMovement::where('sale_id', $sale->id)->firstOrFail();

        $this->assertSame($seller->id, $sale->user_id);
        $this->assertSame($cashBox->id, $movement->cash_box_id);
        $this->assertSame($seller->id, $movement->user_id);
        $this->assertSame('12.00', $cashBox->fresh()->total_entries);
        $this->assertSame('20.00', $sale->cash_received);
        $this->assertSame('8.00', $sale->change_amount);
    }

    public function test_a_new_sale_keeps_the_configured_receipt_series_and_correlative(): void
    {
        $user = $this->seller();
        $product = $this->product();
        CompanyProfile::create([
            'name' => 'Bodega Central',
            'nit_ruc' => '20123456789',
            'receipt_series' => 'B777',
        ]);
        CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => 100,
            'total_entries' => 0,
            'total_exits' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($user)
            ->post(route('sales.store'), [
                'customer_dni' => '12345678',
                'customer_name' => 'Cliente',
                'payment_method' => 'yape',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 12,
                ]],
            ])
            ->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame('B777', $sale->document_series);
        $this->assertSame($sale->id, $sale->document_number);
        $this->assertSame('B777-'.str_pad((string) $sale->id, 8, '0', STR_PAD_LEFT), $sale->formatted_document_number);
        $this->assertSame('PEN', $sale->currency);
        $this->assertSame('yape', $sale->payment_method);
        $this->assertSame('12.00', $sale->total);
        $this->assertSame('1.83', $sale->tax);
    }

    public function test_a_sale_can_be_registered_without_customer_information(): void
    {
        $user = $this->seller();
        $product = $this->product();
        CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => 20,
            'total_entries' => 0,
            'total_exits' => 0,
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->post(route('sales.store'), [
            'customer_dni' => '',
            'customer_name' => '',
            'payment_method' => 'plin',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 12,
            ]],
        ]);

        $sale = Sale::query()->firstOrFail();
        $response->assertRedirect(route('sales.print', $sale));
        $this->assertSame('CONSUMIDOR-FINAL', $sale->customer->document_id);
        $this->assertSame('plin', $sale->payment_method);

        $this->actingAs($user)
            ->get(route('sales.print', $sale))
            ->assertOk()
            ->assertSee('Plin')
            ->assertSee('Imprimir');
    }

    public function test_the_point_of_sale_returns_the_receipt_for_the_print_modal(): void
    {
        $user = $this->seller();
        $product = $this->product();
        CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => 20,
            'total_entries' => 0,
            'total_exits' => 0,
            'status' => 'open',
        ]);

        $this->actingAs($user)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('id="receiptModal"', false)
            ->assertSee('id="receiptFrame"', false)
            ->assertSee('id="cashReceived"', false)
            ->assertSee('Método de pago')
            ->assertSee('Efectivo recibido')
            ->assertSee('Vuelto')
            ->assertSee('COBRAR (F1)')
            ->assertDontSee('id="paymentModal"', false)
            ->assertSee('Imprimir (F5)')
            ->assertSee('Nueva venta (F6)')
            ->assertSee("e.key === 'F5'", false)
            ->assertSee("e.key === 'F6'", false);

        $response = $this->actingAs($user)->postJson(route('sales.store'), [
            'payment_method' => 'yape',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 12,
            ]],
        ]);

        $sale = Sale::query()->firstOrFail();
        $response->assertCreated()->assertJson([
            'receipt_url' => route('sales.print', $sale),
        ]);
        $this->assertSame('yape', $sale->payment_method);
    }

    public function test_cash_payment_requires_enough_money_and_stores_the_change(): void
    {
        $user = $this->seller();
        $product = $this->product();
        CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => 20,
            'total_entries' => 0,
            'total_exits' => 0,
            'status' => 'open',
        ]);

        $items = [[
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 12,
        ]];

        $this->actingAs($user)
            ->postJson(route('sales.store'), [
                'payment_method' => 'cash',
                'cash_received' => 10,
                'items' => $items,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('sales', 0);

        $this->actingAs($user)
            ->postJson(route('sales.store'), [
                'payment_method' => 'cash',
                'cash_received' => 20,
                'items' => $items,
            ])
            ->assertCreated();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame('20.00', $sale->cash_received);
        $this->assertSame('8.00', $sale->change_amount);

        $this->actingAs($user)
            ->get(route('sales.print', $sale))
            ->assertOk()
            ->assertSee('Recibido:')
            ->assertSee('S/. 20.00')
            ->assertSee('Vuelto:')
            ->assertSee('S/. 8.00');
    }

    public function test_updating_a_sale_keeps_stock_and_cash_box_totals_consistent(): void
    {
        [$user, $customer, $product, $sale, $cashBox] = $this->saleFixture();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'superadmin']));

        $this->actingAs($user)
            ->put(route('sales.update', $sale), [
                'customer_id' => $customer->id,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => 15,
                ]],
            ])
            ->assertRedirect(route('sales.show', $sale));

        $this->assertSame(9, $product->fresh()->stock);
        $this->assertSame('15.00', $sale->fresh()->total);
        $this->assertSame('2.29', $sale->fresh()->tax);
        $this->assertSame('15.00', $cashBox->fresh()->total_entries);
        $this->assertSame('15.00', CashBoxMovement::where('sale_id', $sale->id)->value('amount'));
    }

    public function test_invalid_sale_items_do_not_mutate_stock(): void
    {
        [$user, $customer, $product, $sale, $cashBox] = $this->saleFixture();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'superadmin']));

        $this->actingAs($user)
            ->put(route('sales.update', $sale), [
                'customer_id' => $customer->id,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => -2,
                    'price' => 15,
                ]],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame('20.00', $cashBox->fresh()->total_entries);
        $this->assertSame('20.00', $sale->fresh()->total);
    }

    public function test_a_seller_requests_cancellation_and_an_administrator_authorizes_it(): void
    {
        [$user, , $product, $sale, $cashBox] = $this->saleFixture();

        $this->actingAs($user)->get(route('sales.edit', $sale))->assertForbidden();

        $this->actingAs($user)
            ->delete(route('sales.destroy', $sale), [
                'cancellation_reason' => 'Cliente devolvió los productos',
            ])
            ->assertRedirect(route('sales.index'));

        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame('20.00', $cashBox->fresh()->total_entries);
        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'status' => 'completed',
            'cancellation_requested_by' => $user->id,
            'cancellation_reason' => 'Cliente devolvió los productos',
        ]);
        $this->assertNotNull($sale->fresh()->cancellation_requested_at);

        $admin = User::factory()->create();
        $admin->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']));

        $this->actingAs($admin)
            ->delete(route('sales.destroy', $sale))
            ->assertRedirect(route('sales.index'));

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame('0.00', $cashBox->fresh()->total_entries);
        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'status' => 'cancelled',
            'cancelled_by' => $admin->id,
            'cancellation_requested_by' => $user->id,
            'cancellation_reason' => 'Cliente devolvió los productos',
        ]);
        $this->assertNotNull($sale->fresh()->cancelled_at);
        $this->assertDatabaseHas('sale_details', ['sale_id' => $sale->id]);
        $this->assertDatabaseHas('cash_box_movements', [
            'sale_id' => $sale->id,
            'status' => 'cancelled',
        ]);

        $this->actingAs($user)
            ->delete(route('sales.destroy', $sale))
            ->assertForbidden();

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_sale_detail_contains_an_80mm_thermal_receipt_with_correct_totals(): void
    {
        [$user, $customer, , $sale] = $this->saleFixture();
        CompanyProfile::create([
            'name' => 'Bodega Central',
            'nit_ruc' => '20123456789',
            'receipt_series' => 'B001',
            'business_activity' => 'Venta de abarrotes',
            'address' => 'Av. Principal 123',
            'district' => 'Miraflores',
            'province' => 'Lima',
            'phone' => '014445555',
        ]);

        $this->actingAs($user)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('id="thermal-receipt"', false)
            ->assertSee('prepareThermalPageSize', false)
            ->assertSee('BOLETA DE VENTA ELECTRÓNICA')
            ->assertSee($sale->formatted_document_number)
            ->assertSee('Bodega Central')
            ->assertSee('20123456789')
            ->assertSee('Miraflores, Lima')
            ->assertSee('OP. GRAVADA')
            ->assertSee('Representación impresa de la boleta de venta electrónica')
            ->assertSee($customer->document_id)
            ->assertSee('Producto de prueba')
            ->assertSee('Unit. S/. 10.00')
            ->assertSee('S/. 16.95')
            ->assertSee('S/. 3.05')
            ->assertSee('S/. 20.00')
            ->assertDontSee('S/. 23.19')
            ->assertDontSee('producto(s)')
            ->assertDontSee('c/u');

        $this->actingAs($user)
            ->get(route('sales.print', $sale))
            ->assertOk()
            ->assertSee('Nueva venta (F6)')
            ->assertSee("event.key === 'F6'", false)
            ->assertSee('@page { margin: 0 !important; }', false)
            ->assertSee('html, body { width: 80mm !important; margin: 0 !important; padding: 0 !important; }', false)
            ->assertSee('font-family: Arial, Helvetica, sans-serif; font-size: 12px; font-weight: 600;', false)
            ->assertSee('Unit. S/. 10.00')
            ->assertDontSee('producto(s)')
            ->assertDontSee('c/u')
            ->assertDontSee('setTimeout(() => window.print()', false);
    }

    public function test_sales_history_can_be_filtered_between_two_dates(): void
    {
        $user = $this->seller();
        $oldCustomer = Customer::create(['name' => 'Cliente fuera del rango', 'document_id' => '11111111']);
        $currentCustomer = Customer::create(['name' => 'Cliente dentro del rango', 'document_id' => '22222222']);

        $oldSale = Sale::create([
            'user_id' => $user->id,
            'customer_id' => $oldCustomer->id,
            'sale_date' => '2026-08-10',
            'total' => 10,
            'tax' => 1.53,
            'status' => 'completed',
        ]);
        $oldSale->forceFill(['created_at' => '2026-08-10 10:00:00'])->saveQuietly();

        $currentSale = Sale::create([
            'user_id' => $user->id,
            'customer_id' => $currentCustomer->id,
            'sale_date' => '2026-09-15',
            'total' => 20,
            'tax' => 3.05,
            'status' => 'completed',
        ]);
        $currentSale->forceFill(['created_at' => '2026-09-15 10:00:00'])->saveQuietly();

        $this->actingAs($user)
            ->get(route('sales.index', ['from' => '2026-09-01', 'to' => '2026-09-30']))
            ->assertOk()
            ->assertSee('Cliente dentro del rango')
            ->assertDontSee('Cliente fuera del rango')
            ->assertSee('value="2026-09-01"', false)
            ->assertSee('value="2026-09-30"', false);
    }

    private function saleFixture(): array
    {
        $user = $this->seller();
        $customer = Customer::create(['name' => 'Cliente', 'document_id' => '12345678']);
        $product = $this->product(stock: 8);
        $sale = Sale::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'sale_date' => now(),
            'total' => 20,
            'tax' => 3.05,
            'status' => 'completed',
        ]);
        $sale->details()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10,
            'subtotal' => 20,
        ]);
        $cashBox = CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => 0,
            'total_entries' => 20,
            'total_exits' => 0,
            'status' => 'open',
        ]);
        CashBoxMovement::create([
            'cash_box_id' => $cashBox->id,
            'user_id' => $user->id,
            'type' => 'entry',
            'amount' => 20,
            'concept' => 'Venta',
            'description' => "Venta #{$sale->id}",
            'sale_id' => $sale->id,
        ]);

        return [$user, $customer, $product, $sale, $cashBox];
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

    public function test_only_a_superadministrator_can_edit_a_sale(): void
    {
        [, , , $sale] = $this->saleFixture();
        $admin = User::factory()->create();
        $admin->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin']));
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'superadmin']));

        $this->actingAs($admin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertDontSee('href="'.route('sales.edit', $sale).'"', false);
        $this->actingAs($admin)->get(route('sales.edit', $sale))->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('href="'.route('sales.edit', $sale).'"', false);
        $this->actingAs($superAdmin)->get(route('sales.edit', $sale))->assertOk();
    }

    private function seller(): User
    {
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'user']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
