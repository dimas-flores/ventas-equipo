<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_regular_user_cannot_manage_users_or_roles(): void
    {
        $regularRole = Role::create(['name' => 'user']);
        $adminRole = Role::create(['name' => 'admin']);
        $regularUser = User::factory()->create();
        $regularUser->assignRole($regularRole);
        $target = User::factory()->create();
        $target->assignRole($regularRole);

        $this->actingAs($regularUser)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->put(route('users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $adminRole->name,
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('admin'));
    }

    public function test_the_personnel_form_only_allows_seller_and_administrator_roles(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'user']);
        Role::firstOrCreate(['name' => 'superadmin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Acceso a las ventanas')
            ->assertSee('name="access_modules[]"', false)
            ->assertSee('Vendedor')
            ->assertSee('Administrador')
            ->assertDontSee('Superadministrador');

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Usuario prohibido',
                'email' => 'super@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'superadmin',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'super@example.com']);
    }

    public function test_an_administrator_can_customize_a_users_window_access(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'user']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Usuario personalizado',
                'email' => 'personalizado@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'user',
                'access_configured' => '1',
                'access_modules' => ['dashboard', 'products'],
            ])
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'personalizado@example.com')->firstOrFail();
        $this->assertSame(['dashboard', 'products'], $user->access_modules);
        $this->assertTrue($user->canAccessModule('products'));
        $this->assertFalse($user->canAccessModule('sales'));

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('products.index'))->assertOk();
        $this->actingAs($user)->get(route('sales.index'))->assertForbidden();
        $this->actingAs($user)->get(route('expenses.index'))->assertForbidden();

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'user',
                'access_configured' => '1',
                'access_modules' => ['dashboard', 'expenses'],
            ])
            ->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame(['dashboard', 'expenses'], $user->access_modules);
        $this->actingAs($user)->get(route('products.index'))->assertForbidden();
        $this->actingAs($user)->get(route('expenses.index'))->assertOk();
    }

    public function test_audit_access_cannot_be_assigned_from_the_personnel_form(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Auditor no permitido',
                'email' => 'auditor@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'admin',
                'access_configured' => '1',
                'access_modules' => ['dashboard', 'audit'],
            ])
            ->assertSessionHasErrors('access_modules.1');

        $this->assertDatabaseMissing('users', ['email' => 'auditor@example.com']);
    }
}
