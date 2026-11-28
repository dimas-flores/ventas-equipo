<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_first_superadministrator_interactively(): void
    {
        $this->artisan('app:create-superadmin')
            ->expectsQuestion('Nombre de usuario', 'propietario')
            ->expectsQuestion('Correo electrónico', 'propietario@example.com')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres, con letras y números)', 'ClaveSegura2026')
            ->expectsQuestion('Confirmar contraseña', 'ClaveSegura2026')
            ->expectsOutputToContain('Superadministrador creado')
            ->assertSuccessful();

        $user = User::where('email', 'propietario@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole('superadmin'));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_it_refuses_to_create_a_second_superadministrator(): void
    {
        $role = Role::findOrCreate('superadmin');
        $existing = User::factory()->create();
        $existing->assignRole($role);

        $this->artisan('app:create-superadmin')
            ->expectsOutputToContain('Ya existe un superadministrador')
            ->assertFailed();

        $this->assertSame(1, User::role('superadmin')->count());
    }
}
