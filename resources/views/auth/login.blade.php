<x-guest-layout>
    @php
        $loginStatus = session('status') ?: (request()->boolean('expired')
            ? 'Tu sesión venció. Vuelve a iniciar sesión.'
            : null);
    @endphp
    <x-auth-session-status class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" :status="$loginStatus" />

    <header class="mb-7 text-center">
        <h2 class="auth-display text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Iniciar sesión</h2>
        <p class="mt-1 text-xs text-slate-500 sm:text-sm">Ingresa tus credenciales para acceder al sistema</p>
    </header>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="login" :value="__('Usuario')" class="mb-1.5 text-sm font-medium text-slate-700" />
            <div class="auth-input-shell">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM5 21a7 7 0 0114 0" />
                    </svg>
                </span>
                <input
                    id="login"
                    class="auth-field-input"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Ej. admin"
                >
            </div>
            <x-input-error :messages="$errors->get('login')" class="mt-2 text-xs" />
        </div>

        <div x-data="{ show: false }">
            <x-input-label for="password" :value="__('Contraseña')" class="mb-1.5 text-sm font-medium text-slate-700" />
            <div class="auth-input-shell">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 11V8a5 5 0 0110 0v3m-11 0h12a2 2 0 012 2v7H4v-7a2 2 0 012-2z" />
                    </svg>
                </span>
                <input
                    id="password"
                    class="auth-field-input pr-11"
                    :type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••••••"
                >
                <button
                    type="button"
                    @click="show = !show"
                    :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition-colors hover:text-brand-700 focus:outline-none"
                >
                    <svg x-show="!show" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                        <circle cx="12" cy="12" r="3" stroke-width="1.8" />
                    </svg>
                    <svg x-cloak x-show="show" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.6 10.7a2 2 0 002.7 2.7M9.9 5.2A10.8 10.8 0 0112 5c6 0 9.5 7 9.5 7a17 17 0 01-2.1 3.1M6.2 6.3C3.8 8 2.5 12 2.5 12s3.5 7 9.5 7a10 10 0 004.1-.9" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2 text-xs" />
        </div>

        <label for="remember_me" class="flex cursor-pointer select-none items-center pt-1">
            <input id="remember_me" type="checkbox" class="h-4 w-4 cursor-pointer rounded border-slate-300 text-brand-700 focus:ring-brand-700 focus:ring-offset-0" name="remember">
            <span class="ml-2.5 text-xs text-slate-600">Mantener sesión iniciada en este equipo</span>
        </label>

        <div class="pt-2">
            <button type="submit" class="auth-submit group">
                <svg class="h-4 w-4 text-white transition-colors group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5m5 5H3" />
                </svg>
                <span>Ingresar al sistema</span>
            </button>
        </div>
    </form>

    <footer class="mt-8 border-t border-slate-100 pt-5 text-center">
        <p class="text-xs text-slate-500">Desarrollado por</p>
        <p class="mt-1 text-sm font-semibold text-slate-800">Dimas Mijael Flores Yerba</p>
    </footer>
</x-guest-layout>
