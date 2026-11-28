<?php

namespace Tests\Feature;

use App\Models\CashBox;
use App\Models\CashBoxMovement;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_can_generate_the_daily_sales_report(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $seller = User::factory()->create(['name' => 'Vendedor Demo']);
        $customer = Customer::create(['name' => 'Cliente', 'document_id' => '12345678']);

        Sale::create([
            'user_id' => $seller->id,
            'customer_id' => $customer->id,
            'sale_date' => today(),
            'total' => 30,
            'tax' => 4.58,
            'currency' => 'PEN',
            'payment_method' => 'yape',
            'status' => 'completed',
        ]);
        $cashBox = CashBox::create([
            'user_id' => $seller->id,
            'opening_date' => today(),
            'opening_balance' => 0,
            'total_entries' => 30,
            'total_exits' => 5,
            'status' => 'open',
        ]);
        CashBoxMovement::create([
            'cash_box_id' => $cashBox->id,
            'user_id' => $seller->id,
            'type' => 'entry',
            'amount' => 30,
            'concept' => 'Venta',
        ]);
        CashBoxMovement::create([
            'cash_box_id' => $cashBox->id,
            'user_id' => $seller->id,
            'type' => 'exit',
            'amount' => 5,
            'concept' => 'Transporte',
            'description' => 'Movilidad del local',
        ]);

        Sale::create([
            'user_id' => $seller->id,
            'customer_id' => $customer->id,
            'sale_date' => today(),
            'total' => 18,
            'tax' => 2.75,
            'currency' => 'PEN',
            'payment_method' => 'cash',
            'status' => 'cancelled',
            'cancellation_requested_at' => today()->addDay()->setHour(10),
            'cancellation_requested_by' => $seller->id,
            'cancelled_at' => today()->addDay()->setHour(11),
            'cancelled_by' => $admin->id,
            'cancellation_reason' => 'Devolución de prueba',
        ]);

        $report = $this->actingAs($admin)->get(route('reports.sales'));

        $report
            ->assertOk()
            ->assertSee('Descargar PDF')
            ->assertSee('Vendedor Demo')
            ->assertSee('Yape')
            ->assertSee('S/. 30.00')
            ->assertSee('A. Conciliación por medio de pago')
            ->assertSee('B. Resumen diario')
            ->assertSee('C. Detalle de ventas')
            ->assertSee('Ingreso válido')
            ->assertSee('Ventas válidas')
            ->assertSee('S/. 5.00')
            ->assertSee('Detalle de gastos')
            ->assertSee('Movilidad del local')
            ->assertSee('Ventas anuladas')
            ->assertSee('S/. 18.00')
            ->assertSeeInOrder(['C. Detalle de ventas', 'Anulada', 'S/. 18.00'])
            ->assertDontSee('Rendimiento por producto')
            ->assertDontSee('Compras de inventario por producto')
            ->assertDontSee('Resultado del periodo');

        $report
            ->assertViewHas('salesTotal', 30.0)
            ->assertViewHas('cancelledSalesTotal', 18.0)
            ->assertViewHas('salesCount', 1)
            ->assertViewHas('cancelledSalesCount', 1);

        $pdf = $this->actingAs($admin)->get(route('reports.sales.pdf', [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]));

        $pdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_a_seller_cannot_open_the_consolidated_report(): void
    {
        $seller = User::factory()->create();

        $this->actingAs($seller)->get(route('reports.sales'))->assertForbidden();
        $this->actingAs($seller)->get(route('reports.sales.pdf'))->assertForbidden();
    }

    public function test_report_renders_when_there_are_no_sales_or_expenses(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('No hay ventas para mostrar.')
            ->assertViewHas('salesCount', 0)
            ->assertViewHas('cancelledSalesCount', 0)
            ->assertViewHas('salesTotal', 0.0);

        $pdf = $this->actingAs($admin)->get(route('reports.sales.pdf'));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_report_renders_when_the_period_only_contains_a_cancelled_sale(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $seller = User::factory()->create(['name' => 'Vendedor Anulación']);
        $customer = Customer::create(['name' => 'Cliente', 'document_id' => '44556677']);

        Sale::create([
            'user_id' => $seller->id,
            'customer_id' => $customer->id,
            'sale_date' => today(),
            'total' => 25,
            'tax' => 3.81,
            'currency' => 'PEN',
            'payment_method' => 'cash',
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $admin->id,
            'cancellation_reason' => 'Prueba de anulación',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('Vendedor Anulación')
            ->assertSee('Anulada')
            ->assertViewHas('salesCount', 0)
            ->assertViewHas('cancelledSalesCount', 1)
            ->assertViewHas('cancelledSalesTotal', 25.0);
    }
}
