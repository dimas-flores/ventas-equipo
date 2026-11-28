<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full assets-pending">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="session-keep-alive-url" content="{{ route('session.keep-alive') }}">
        <meta name="session-keep-alive-mode" content="{{ auth()->user()->isAdministrator() ? 'activity' : 'continuous' }}">
        <meta name="login-url" content="{{ route('login') }}">
        <meta name="asset-diagnostics-url" content="{{ route('diagnostics.assets') }}">
        @if(session('clear_product_intake_draft'))
            <meta name="clear-local-draft" content="sisventas:product-intake-draft:v1:user-{{ auth()->id() }}">
        @endif

        <title>{{ $companyProfile?->name ?? config('app.name', 'DevVentas') }}</title>

        @if($companyProfile?->icon || $companyProfile?->logo)
            <link rel="icon" href="{{ route('business.icon') }}?v={{ $companyProfile->updated_at?->timestamp }}">
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('partials.asset-guard-head')
    </head>
    <body class="app-body h-full antialiased text-slate-800">
        @include('partials.asset-loading-screen')
        <div x-data="{ sidebarOpen: false, desktopSidebar: window.innerWidth >= 1024 }"
            @resize.window="desktopSidebar = window.innerWidth >= 1024"
            @keydown.escape.window="if (sidebarOpen) { sidebarOpen = false; $refs.menuToggle.focus() }"
            class="flex h-screen overflow-hidden bg-[#f6f8f7]">

            @include('layouts.navigation')

            <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
                <header class="relative z-30 flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-4  sm:px-6 lg:h-20 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" x-ref="menuToggle" @click="sidebarOpen = true"
                            :aria-expanded="sidebarOpen.toString()" aria-controls="mainSidebar"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden"
                            aria-label="Abrir menú">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div class="min-w-0 [&_h2]:truncate [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-slate-900 sm:[&_h2]:text-xl">
                            {{ $header ?? '' }}
                        </div>
                    </div>

                    <div class="hidden items-center gap-2 sm:flex">
                        <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ auth()->user()->isAdministrator() ? 'Administración' : 'Punto de venta' }}
                        </span>
                    </div>
                </header>

                <main class="app-main flex-1 overflow-x-hidden overflow-y-auto bg-[#f6f8f7]">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
