<?php

namespace Tests\Feature;

use App\Models\CashBox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_an_expense_with_its_description(): void
    {
        $user = $this->userWithRole('admin');
        $cashBox = $this->openCashBox($user, 100);

        $this->actingAs($user)->postJson(route('cash-boxes.register-exit'), [
            'amount' => 25.50,
            'concept' => 'Servicios',
            'description' => 'Pago de internet',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame('25.50', $cashBox->fresh()->total_exits);
        $this->assertDatabaseHas('cash_box_movements', [
            'cash_box_id' => $cashBox->id,
            'type' => 'exit',
            'amount' => 25.50,
            'description' => 'Pago de internet',
        ]);
    }

    public function test_it_rejects_an_expense_that_exceeds_available_cash(): void
    {
        $user = $this->userWithRole('admin');
        $cashBox = $this->openCashBox($user, 10);

        $this->actingAs($user)->postJson(route('cash-boxes.register-exit'), [
            'amount' => 11,
            'concept' => 'Gasto',
        ])->assertUnprocessable()->assertJson(['error' => 'La caja no tiene saldo suficiente para registrar este gasto.']);

        $this->assertSame('0.00', $cashBox->fresh()->total_exits);
        $this->assertDatabaseCount('cash_box_movements', 0);
    }

    public function test_a_user_can_register_and_view_an_expense_from_the_expense_module(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $cashBox = $this->openCashBox($admin, 100);

        $this->actingAs($user)
            ->get(route('expenses.create'))
            ->assertOk()
            ->assertSee('Categoría del gasto');

        $this->actingAs($user)
            ->post(route('expenses.store'), [
                'amount' => 18.50,
                'concept' => 'Servicios',
                'description' => 'Recarga de internet',
            ])
            ->assertRedirect(route('expenses.index'));

        $this->assertSame('18.50', $cashBox->fresh()->total_exits);
        $this->actingAs($user)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Servicios')
            ->assertSee('Recarga de internet');
    }

    public function test_a_seller_only_sees_their_own_expenses(): void
    {
        $admin = $this->userWithRole('admin');
        $seller = $this->userWithRole('user');
        $otherUser = User::factory()->create();
        $cashBox = $this->openCashBox($admin, 100);

        $cashBox->movements()->create([
            'user_id' => $seller->id,
            'type' => 'exit',
            'amount' => 5,
            'concept' => 'Transporte',
            'description' => 'Gasto propio',
        ]);
        $cashBox->movements()->create([
            'user_id' => $otherUser->id,
            'type' => 'exit',
            'amount' => 8,
            'concept' => 'Servicios',
            'description' => 'Gasto ajeno',
        ]);

        $this->actingAs($seller)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Gasto propio')
            ->assertDontSee('Gasto ajeno');
    }

    public function test_a_seller_cannot_manage_their_cash_box(): void
    {
        $admin = $this->userWithRole('admin');
        $sellerRole = Role::firstOrCreate(['name' => 'user']);
        $seller = User::factory()->create();
        $seller->assignRole($sellerRole);
        $cashBox = $this->openCashBox($admin, 100);

        $this->actingAs($seller)
            ->post(route('cash-boxes.close', $cashBox))
            ->assertForbidden();

        $this->assertSame('open', $cashBox->fresh()->status);
    }

    public function test_an_administrator_opens_the_only_cash_box_and_it_is_shared_with_sellers(): void
    {
        $admin = $this->userWithRole('admin');
        $otherAdmin = $this->userWithRole('superadmin');
        $seller = $this->userWithRole('user');

        $this->actingAs($admin)
            ->post(route('cash-boxes.store'), [
                'opening_balance' => 150,
                'observations' => 'Apertura del día',
            ])
            ->assertRedirect(route('cash-boxes.index'))
            ->assertSessionHas('success');

        $cashBox = CashBox::query()->firstOrFail();

        $this->assertSame($admin->id, $cashBox->user_id);
        $this->assertSame(CashBox::MAIN_BRANCH_KEY, $cashBox->active_branch_key);
        $this->assertTrue($seller->hasOpenBox());

        $this->actingAs($otherAdmin)
            ->post(route('cash-boxes.store'), ['opening_balance' => 50])
            ->assertRedirect(route('cash-boxes.index'))
            ->assertSessionHas('error', 'La sucursal ya tiene una caja abierta.');

        $this->assertDatabaseCount('cash_boxes', 1);
    }

    public function test_only_a_superadministrator_can_edit_a_cash_box(): void
    {
        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('superadmin');
        $cashBox = $this->openCashBox($admin, 100);

        $this->actingAs($admin)
            ->get(route('cash-boxes.index'))
            ->assertOk()
            ->assertSee('Entrada manual')
            ->assertSee('Cerrar caja')
            ->assertDontSee('href="'.route('cash-boxes.edit', $cashBox).'"', false);
        $this->actingAs($admin)->get(route('cash-boxes.edit', $cashBox))->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('cash-boxes.index'))
            ->assertOk()
            ->assertSee('href="'.route('cash-boxes.edit', $cashBox).'"', false);
        $this->actingAs($superAdmin)->get(route('cash-boxes.edit', $cashBox))->assertOk();
    }

    private function openCashBox(User $user, float $openingBalance): CashBox
    {
        return CashBox::create([
            'user_id' => $user->id,
            'opening_date' => now(),
            'opening_balance' => $openingBalance,
            'total_entries' => 0,
            'total_exits' => 0,
            'status' => 'open',
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
