<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private string $agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/140.0.0.0 Safari/537.36';

    public function test_successful_and_failed_logins_capture_the_client_context(): void
    {
        $role = Role::firstOrCreate(['name' => 'user']);
        $user = User::factory()->create(['name' => 'Cajero Demo']);
        $user->assignRole($role);

        $this->withServerVariables([
            'REMOTE_ADDR' => '192.168.1.25',
            'HTTP_USER_AGENT' => $this->agent,
        ])->post('/login', [
            'login' => $user->name,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $success = AuditLog::where('event_type', 'login_success')->sole();
        $this->assertSame($user->id, $success->user_id);
        $this->assertSame('192.168.1.25', $success->ip_address);
        $this->assertSame('Google Chrome', $success->browser);
        $this->assertSame('Windows 10/11', $success->platform);
        $this->assertSame('Computadora', $success->device);
        $this->assertNotNull($success->session_hash);

        auth()->logout();

        $this->withServerVariables([
            'REMOTE_ADDR' => '10.0.0.8',
            'HTTP_USER_AGENT' => $this->agent,
        ])->post('/login', [
            'login' => $user->name,
            'password' => 'incorrecta',
        ])->assertSessionHasErrors('login');

        $failure = AuditLog::where('event_type', 'login_failed')->sole();
        $this->assertSame($user->id, $failure->user_id);
        $this->assertSame('Cajero Demo', $failure->user_identifier);
        $this->assertSame('10.0.0.8', $failure->ip_address);
        $this->assertSame(422, $failure->status_code);
    }

    public function test_authenticated_changes_are_audited_without_storing_passwords(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('User-Agent', $this->agent)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'NuevaClave-123',
                'password_confirmation' => 'NuevaClave-123',
            ])->assertSessionHasNoErrors();

        $log = AuditLog::where('event_type', 'data_change')->sole();
        $this->assertSame('password.update', $log->route_name);
        $this->assertSame(302, $log->status_code);
        $encodedMetadata = json_encode($log->metadata);
        $this->assertStringNotContainsString('NuevaClave-123', $encodedMetadata);
        $this->assertStringNotContainsString('password', json_encode($log->metadata['datos']['password'] ?? null));
        $this->assertSame('[PROTEGIDO]', $log->metadata['datos']['password']);
    }

    public function test_only_superadministrators_can_review_audit_logs(): void
    {
        $admin = $this->userWithRole('admin');
        $seller = $this->userWithRole('user');

        $this->actingAs($admin)
            ->get(route('audit.index'))
            ->assertForbidden();

        $this->actingAs($seller)->get(route('audit.index'))->assertForbidden();
    }

    public function test_a_superadministrator_has_management_and_audit_access(): void
    {
        $superAdmin = $this->userWithRole('superadmin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Productos')
            ->assertSee('Inventario físico')
            ->assertSee('Etiquetas')
            ->assertSee('Auditoría')
            ->assertSee('Superadministrador');

        $this->actingAs($superAdmin)->get(route('audit.index'))->assertOk();
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
