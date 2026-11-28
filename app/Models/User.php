<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const MODULE_LABELS = [
        'dashboard' => 'Resumen',
        'sales' => 'Ventas',
        'expenses' => 'Gastos',
        'cash' => 'Caja',
        'products' => 'Productos',
        'inventory' => 'Inventario físico',
        'tickets' => 'Etiquetas',
        'reports' => 'Reportes',
        'users' => 'Personal',
        'business' => 'Mi empresa',
        'audit' => 'Auditoría',
    ];

    public const ROLE_MODULES = [
        'user' => ['dashboard', 'sales', 'expenses'],
        'admin' => ['dashboard', 'sales', 'cash', 'expenses', 'products', 'inventory', 'tickets', 'reports', 'users', 'business'],
        'superadmin' => ['dashboard', 'sales', 'cash', 'expenses', 'products', 'inventory', 'tickets', 'reports', 'users', 'business', 'audit'],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'access_modules',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'access_modules' => 'array',
        ];
    }

    public function cashBoxes()
    {
        return $this->hasMany(CashBox::class);
    }

    /**
     * Verifica si la sucursal principal tiene una caja abierta.
     */
    public function hasOpenBox(): bool
    {
        return CashBox::hasCurrentOpen();
    }

    public function isAdministrator(): bool
    {
        return $this->hasAnyRole(['admin', 'superadmin']);
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->hasRole('superadmin')) {
            return true;
        }

        if ($this->access_modules !== null) {
            return in_array($module, $this->access_modules, true);
        }

        return collect($this->getRoleNames())
            ->contains(fn (string $role) => in_array($module, self::ROLE_MODULES[$role] ?? [], true));
    }

    /** @return array<int, string> */
    public function resolvedAccessModules(): array
    {
        if ($this->hasRole('superadmin')) {
            return array_keys(self::MODULE_LABELS);
        }

        if ($this->access_modules !== null) {
            return $this->access_modules;
        }

        return collect($this->getRoleNames())
            ->flatMap(fn (string $role) => self::ROLE_MODULES[$role] ?? [])
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<string, string> */
    public static function assignableModuleLabels(): array
    {
        return collect(self::MODULE_LABELS)->except('audit')->all();
    }

    /** @return array<string, string> */
    public static function assignableRoles(): array
    {
        return [
            'user' => 'Vendedor',
            'admin' => 'Administrador',
        ];
    }

    public function landingRouteName(): string
    {
        $routes = [
            'dashboard' => 'dashboard',
            'sales' => 'sales.index',
            'expenses' => 'expenses.index',
            'cash' => 'cash-boxes.index',
            'products' => 'products.index',
            'inventory' => 'inventory-counts.index',
            'tickets' => 'tickets.index',
            'reports' => 'reports.sales',
            'users' => 'users.index',
            'business' => 'business.edit',
            'audit' => 'audit.index',
        ];

        foreach ($routes as $module => $route) {
            if ($this->canAccessModule($module)) {
                return $route;
            }
        }

        return 'profile.edit';
    }
}
