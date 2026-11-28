<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        $returnTo = $request->query('return_to');
        if (is_string($returnTo) && str_starts_with($returnTo, '/') && ! str_starts_with($returnTo, '//')) {
            $request->session()->put('url.intended', url($returnTo));
        }

        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        AuditLogger::record($request, [
            'event_type' => 'login_success',
            'action' => 'Inicio de sesión correcto',
            'route_name' => 'login',
            'status_code' => 302,
        ]);

        return redirect()->intended(route($request->user()->landingRouteName()));
    }

    /**
     * Renew an authenticated browser session without changing application data.
     */
    public function keepAlive(): Response
    {
        return response()->noContent();
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        AuditLogger::record($request, [
            'event_type' => 'logout',
            'action' => 'Cierre de sesión',
            'route_name' => 'logout',
            'status_code' => 302,
        ]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
