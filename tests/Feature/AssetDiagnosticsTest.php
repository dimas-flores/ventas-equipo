<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AssetDiagnosticsTest extends TestCase
{
    public function test_the_browser_can_report_a_delayed_stylesheet(): void
    {
        Log::spy();

        $this->postJson(route('diagnostics.assets'), [
            'reason' => 'timeout',
            'page_url' => 'https://tienda.example.test/login',
            'stylesheet_url' => 'https://tienda.example.test/build/assets/app.css',
            'elapsed_ms' => 3500,
            'resource_duration_ms' => 3490,
            'transfer_size' => 0,
            'online' => true,
            'connection_type' => '4g',
        ])->assertNoContent();

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message, array $context) => str_contains($message, 'estilos del sistema')
                && $context['reason'] === 'timeout'
                && $context['elapsed_ms'] === 3500
            );
    }

    public function test_asset_diagnostics_rejects_an_unknown_reason(): void
    {
        $this->postJson(route('diagnostics.assets'), [
            'reason' => 'unknown',
        ])->assertUnprocessable();
    }
}
