<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_can_open_the_ticket_generator(): void
    {
        $user = $this->admin();
        $product = $this->product();

        $this->actingAs($user)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Tickets y etiquetas para imprenta')
            ->assertSee($product->name)
            ->assertSee('Descargar PDF');
    }

    public function test_selected_product_quantities_are_exported_as_a_pdf(): void
    {
        $user = $this->admin();
        $product = $this->product();

        $response = $this->actingAs($user)
            ->post(route('tickets.pdf'), [
                'show_price' => '1',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 3,
                ]],
            ]);

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_a_pdf_cannot_exceed_500_labels(): void
    {
        $user = $this->admin();
        $first = $this->product('ETIQUETA-001');
        $second = $this->product('ETIQUETA-002');

        $this->actingAs($user)
            ->from(route('tickets.index'))
            ->post(route('tickets.pdf'), [
                'items' => [
                    ['product_id' => $first->id, 'quantity' => 300],
                    ['product_id' => $second->id, 'quantity' => 300],
                ],
            ])
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHasErrors('items');
    }

    private function product(string $code = 'ETIQUETA-001'): Product
    {
        return Product::create([
            'code' => $code,
            'name' => 'Producto para etiqueta',
            'purchase_price' => 8,
            'sale_price' => 10,
            'stock' => 20,
            'min_stock' => 2,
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
