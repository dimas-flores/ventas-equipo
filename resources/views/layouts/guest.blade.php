<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full assets-pending">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="asset-diagnostics-url" content="{{ route('diagnostics.assets') }}">

        <title>{{ $companyProfile?->name ?? config('app.name', 'DevVentas') }} — Acceso al sistema</title>

        @if($companyProfile?->icon || $companyProfile?->logo)
            <link rel="icon" href="{{ route('business.icon') }}?v={{ $companyProfile->updated_at?->timestamp }}">
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('partials.asset-guard-head')
    </head>
    <body class="auth-body h-full antialiased">
        @include('partials.asset-loading-screen')
        <div class="auth-shell min-h-screen">
            <main class="relative z-10 flex flex-1 items-center justify-center px-4 py-8 sm:py-10">
                <div class="w-full max-w-[480px]">
                    <section class="mb-6 text-center" aria-label="Identidad de la empresa">
                        <div class="relative inline-block">
                            <div class="auth-logo-frame">
                                @if($companyProfile?->logo)
                                    <img src="{{ route('business.logo') }}?v={{ $companyProfile->updated_at?->timestamp }}"
                                        alt="Logo de {{ $companyProfile->name }}" class="h-20 w-24 object-contain sm:h-24 sm:w-28">
                                @elseif($companyProfile?->icon)
                                    <img src="{{ route('business.icon') }}?v={{ $companyProfile->updated_at?->timestamp }}"
                                        alt="Icono de {{ $companyProfile->name }}" class="h-20 w-20 object-contain sm:h-24 sm:w-24">
                                @else
                                    <x-application-logo class="h-20 w-20 fill-current text-brand-700 sm:h-24 sm:w-24" />
                                @endif
                            </div>
                        </div>

                        <h1 class="auth-display mt-4 text-2xl font-semibold text-slate-900 sm:text-3xl">
                            {{ $companyProfile?->name ?? config('app.name', 'DevVentas') }}
                        </h1>
                        <p class="mt-2 text-sm font-normal text-slate-600">
                            Sistema integral de ventas e inventario
                        </p>
                    </section>

                    <div class="auth-card relative overflow-hidden rounded-xl border border-slate-200/90 bg-white px-7 py-8 sm:px-10 sm:py-9">
                        {{ $slot }}
                    </div>
                </div>
            </main>

            <footer class="relative z-10 border-t border-slate-200/70 bg-white px-6 py-4 text-center ">
                <p class="text-xs text-slate-400">
                    <span class="auth-display font-bold text-slate-600">&copy; {{ date('Y') }} {{ $companyProfile?->name ?? config('app.name', 'DevVentas') }}.</span>
                    Todos los derechos reservados.
                </p>
            </footer>
        </div>
    </body>
</html>
