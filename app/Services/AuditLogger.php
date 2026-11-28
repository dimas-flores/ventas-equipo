<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

class AuditLogger
{
    public static function record(Request $request, array $attributes): void
    {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return;
            }

            $user = $attributes['user'] ?? $request->user();
            $userId = $user instanceof User && $user->exists ? $user->id : null;
            $agent = (string) $request->userAgent();
            $client = self::clientFromUserAgent($agent);
            $sessionHash = $request->hasSession() && $request->session()->getId()
                ? hash('sha256', $request->session()->getId())
                : null;

            AuditLog::create([
                'user_id' => $userId,
                'event_type' => $attributes['event_type'] ?? 'data_change',
                'action' => $attributes['action'] ?? 'Operación del sistema',
                'route_name' => $attributes['route_name'] ?? $request->route()?->getName(),
                'method' => $attributes['method'] ?? $request->method(),
                'path' => $attributes['path'] ?? '/'.ltrim($request->path(), '/'),
                'status_code' => $attributes['status_code'] ?? null,
                'user_identifier' => $attributes['user_identifier'] ?? $user?->name,
                'ip_address' => $request->ip(),
                'browser' => $client['browser'],
                'platform' => $client['platform'],
                'device' => $client['device'],
                'session_hash' => $sessionHash,
                'user_agent' => $agent ?: null,
                'metadata' => $attributes['metadata'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public static function requestData(Request $request): array
    {
        return self::sanitize($request->all());
    }

    private static function sanitize(mixed $value, ?string $key = null): mixed
    {
        if ($key && preg_match('/password|token|secret|authorization|cookie/i', $key)) {
            return '[PROTEGIDO]';
        }

        if ($value instanceof UploadedFile) {
            return [
                'archivo' => $value->getClientOriginalName(),
                'tipo' => $value->getClientMimeType(),
                'tamano' => $value->getSize(),
            ];
        }

        if (is_array($value)) {
            $clean = [];
            foreach ($value as $itemKey => $itemValue) {
                if ($itemKey === '_token') {
                    continue;
                }
                $clean[$itemKey] = self::sanitize($itemValue, (string) $itemKey);
            }

            return $clean;
        }

        if (is_string($value) && mb_strlen($value) > 1000) {
            return mb_substr($value, 0, 1000).'…';
        }

        return $value;
    }

    /** @return array{browser:string, platform:string, device:string} */
    private static function clientFromUserAgent(string $agent): array
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Microsoft Edge',
            str_contains($agent, 'OPR/'), str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Google Chrome',
            str_contains($agent, 'Firefox/') => 'Mozilla Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Desconocido',
        };
        $platform = match (true) {
            str_contains($agent, 'Windows NT 10.0') => 'Windows 10/11',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS/iPadOS',
            str_contains($agent, 'Mac OS X') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Desconocido',
        };
        $device = match (true) {
            str_contains($agent, 'iPad'), str_contains($agent, 'Tablet') => 'Tablet',
            str_contains($agent, 'Mobile'), str_contains($agent, 'Android'), str_contains($agent, 'iPhone') => 'Móvil',
            $agent === '' => 'Desconocido',
            default => 'Computadora',
        };

        return compact('browser', 'platform', 'device');
    }
}
