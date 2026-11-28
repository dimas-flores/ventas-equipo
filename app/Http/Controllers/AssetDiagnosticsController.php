<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class AssetDiagnosticsController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'in:timeout,stylesheet_error'],
            'page_url' => ['nullable', 'string', 'max:1000'],
            'stylesheet_url' => ['nullable', 'string', 'max:1000'],
            'elapsed_ms' => ['nullable', 'integer', 'min:0', 'max:300000'],
            'resource_duration_ms' => ['nullable', 'numeric', 'min:0', 'max:300000'],
            'transfer_size' => ['nullable', 'integer', 'min:0'],
            'online' => ['nullable', 'boolean'],
            'connection_type' => ['nullable', 'string', 'max:30'],
        ]);

        Log::warning('El navegador no pudo cargar a tiempo los estilos del sistema.', [
            ...$data,
            'user_id' => $request->user()?->id,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);

        return response()->noContent();
    }
}
