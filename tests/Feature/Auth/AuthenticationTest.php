<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response
            ->assertStatus(200)
            ->assertSee('class="h-full assets-pending"', false)
            ->assertSee('Cargando el sistema')
            ->assertSee('window.retryAppStyles', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = $this->seller();

        $response = $this->post('/login', [
            'login' => $user->name,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_also_authenticate_using_their_email(): void
    {
        $user = $this->seller();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_user_returns_to_the_interrupted_page_after_authenticating(): void
    {
        $user = $this->seller();
        $intendedUrl = route('products.create');

        $response = $this->withSession(['url.intended' => $intendedUrl])->post('/login', [
            'login' => $user->name,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect($intendedUrl);
    }

    public function test_login_accepts_a_local_return_path(): void
    {
        $this->get('/login?expired=1&return_to='.urlencode('/products/create'))
            ->assertOk()
            ->assertSessionHas('url.intended', url('/products/create'));
    }

    public function test_login_rejects_an_external_return_path(): void
    {
        $this->get('/login?return_to='.urlencode('//example.com'))
            ->assertOk()
            ->assertSessionMissing('url.intended');
    }

    public function test_authenticated_user_can_renew_the_active_session(): void
    {
        $this->actingAs($this->seller())
            ->postJson(route('session.keep-alive'))
            ->assertNoContent();
    }

    public function test_guest_cannot_renew_a_session(): void
    {
        $this->postJson(route('session.keep-alive'))
            ->assertUnauthorized();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = $this->seller();

        $this->post('/login', [
            'login' => $user->name,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = $this->seller();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    private function seller(): User
    {
        $role = Role::firstOrCreate(['name' => 'user']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
