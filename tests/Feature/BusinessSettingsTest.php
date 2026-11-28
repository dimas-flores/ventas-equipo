<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_save_the_company_profile(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('business.update'), [
                'name' => 'Bodega Central',
                'nit_ruc' => '20123456789',
                'receipt_series' => 'B001',
                'business_activity' => 'Venta de abarrotes',
                'email' => 'ventas@bodega.test',
                'website' => 'https://bodega.test',
                'phone' => '014445555',
                'mobile' => '999888777',
                'address' => 'Av. Principal 123',
                'district' => 'Miraflores',
                'province' => 'Lima',
                'department' => 'Lima',
                'country' => 'Perú',
            ])
            ->assertRedirect(route('business.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('businesses', [
            'name' => 'Bodega Central',
            'nit_ruc' => '20123456789',
            'receipt_series' => 'B001',
            'district' => 'Miraflores',
            'province' => 'Lima',
            'mobile' => '999888777',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bodega Central');
    }

    public function test_a_regular_user_cannot_manage_the_company_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('business.edit'))
            ->assertForbidden();
    }

    public function test_an_admin_can_upload_and_serve_the_company_logo(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $logo = UploadedFile::fake()
            ->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='))
            ->mimeType('image/png');
        $icon = UploadedFile::fake()
            ->createWithContent('icon.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='))
            ->mimeType('image/png');

        $this->actingAs($admin)
            ->put(route('business.update'), [
                'name' => 'Bodega Central',
                'nit_ruc' => '20123456789',
                'receipt_series' => 'B001',
                'logo' => $logo,
                'icon' => $icon,
            ])
            ->assertRedirect(route('business.edit'));

        $business = CompanyProfile::query()->firstOrFail();
        Storage::disk('public')->assertExists($business->logo);
        Storage::disk('public')->assertExists($business->icon);

        $this->actingAs($admin)
            ->get(route('business.logo'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->get(route('business.icon'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_the_company_profile_is_a_single_record(): void
    {
        $admin = $this->admin();
        CompanyProfile::create(['name' => 'Nombre anterior', 'nit_ruc' => '10000000001']);

        $this->actingAs($admin)
            ->put(route('business.update'), [
                'name' => 'Nombre actualizado',
                'nit_ruc' => '10000000001',
                'receipt_series' => 'B001',
            ])
            ->assertRedirect(route('business.edit'));

        $this->assertDatabaseCount('businesses', 1);
        $this->assertDatabaseHas('businesses', ['name' => 'Nombre actualizado']);
    }

    public function test_the_login_uses_the_company_brand_and_project_author_without_old_contacts(): void
    {
        CompanyProfile::create([
            'name' => 'Bodega Central',
            'nit_ruc' => '20123456789',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Bodega Central')
            ->assertSee('Desarrollado por')
            ->assertSee('Dimas Mijael Flores Yerba')
            ->assertDontSee('981 829 718')
            ->assertDontSee('devzone.soft@gmail.com')
            ->assertDontSee('SalesPro');

        $this->get('/')->assertRedirect('/login');
    }

    private function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }
}
