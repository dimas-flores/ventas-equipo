<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditUserActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $routeName = $request->route()?->getName();

        if ($request->user()
            && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && ! in_array($routeName, ['login', 'logout', 'session.keep-alive', 'diagnostics.assets'], true)
            && ! str_starts_with((string) $routeName, 'audit.')) {
            AuditLogger::record($request, [
                'event_type' => 'data_change',
                'action' => $this->actionDescription($request),
                'status_code' => $response->getStatusCode(),
                'metadata' => [
                    'datos' => AuditLogger::requestData($request),
                    'parametros_ruta' => collect($request->route()?->parameters() ?? [])
                        ->map(fn ($value) => is_object($value) && isset($value->id) ? $value->id : $value)
                        ->all(),
                ],
            ]);
        }

        return $response;
    }

    private function actionDescription(Request $request): string
    {
        $verb = match ($request->method()) {
            'POST' => 'Registró información en',
            'PUT', 'PATCH' => 'Actualizó información en',
            'DELETE' => 'Eliminó información de',
            default => 'Operó en',
        };
        $module = match (strtok((string) $request->route()?->getName(), '.')) {
            'sales' => 'Ventas',
            'products' => 'Productos',
            'cash-boxes' => 'Caja',
            'expenses' => 'Gastos',
            'business' => 'Mi empresa',
            'profile' => 'Perfil',
            'users' => 'Personal',
            'inventory-counts' => 'Inventario físico',
            'tickets' => 'Etiquetas',
            default => 'Sistema',
        };

        return "{$verb} {$module}";
    }
}
