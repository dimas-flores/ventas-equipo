@php($isAdmin = auth()->user()->isAdministrator())
@php($isSuperAdmin = auth()->user()->hasRole('superadmin'))
@php($hasOpenBox = auth()->user()->hasOpenBox())
@php($canManageCash = auth()->user()->canAccessModule('cash'))
@php($showPrimaryAction = auth()->user()->canAccessModule('sales') && ! ($canManageCash && ! $hasOpenBox && request()->routeIs('cash-boxes.*')))
@php($primaryActionIsSale = $hasOpenBox || ! $canManageCash)
@php($hasInventoryMenu = collect(['products', 'inventory', 'tickets'])->contains(fn ($module) => auth()->user()->canAccessModule($module)))
@php($hasManagementMenu = collect(['reports', 'users', 'business', 'audit'])->contains(fn ($module) => auth()->user()->canAccessModule($module)))

<div x-cloak x-show="sidebarOpen" @click="sidebarOpen = false; $refs.menuToggle.focus()"
    x-transition.opacity class="fixed inset-0 z-40 bg-slate-950/65 backdrop-blur-sm lg:hidden"></div>

<aside id="mainSidebar" :inert="!sidebarOpen && !desktopSidebar"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 transform flex-col border-r border-slate-200 bg-white text-slate-600 shadow-2xl sidebar-motion transition-transform duration-200 lg:static lg:translate-x-0 lg:shadow-none">

    <div class="flex h-20 shrink-0 items-center gap-3.5 border-b border-slate-200 px-5">
        <a href="{{ route(auth()->user()->landingRouteName()) }}" class="flex min-w-0 flex-1 items-center gap-3.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-brand-100 bg-brand-50 p-1.5">
                @if($companyProfile?->icon || $companyProfile?->logo)
                    <img src="{{ route('business.icon') }}?v={{ $companyProfile->updated_at?->timestamp }}" alt="Icono" class="h-full w-full object-contain">
                @else
                    <x-application-logo class="h-8 w-8 fill-current text-brand-700" />
                @endif
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold tracking-tight text-slate-900">
                    {{ $companyProfile?->name ?? config('app.name', 'DevVentas') }}
                </span>
                <span class="block text-xs font-medium text-slate-500">
                    {{ $isAdmin ? 'Administración' : 'Punto de venta' }}
                </span>
            </span>
        </a>
        <button type="button" @click="sidebarOpen = false; $refs.menuToggle.focus()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-900 lg:hidden" aria-label="Cerrar menú">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
    </div>

    @if($showPrimaryAction)
        <div class="px-4 pb-2 pt-5">
            <a href="{{ $primaryActionIsSale ? route('sales.create') : route('cash-boxes.create') }}"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                {{ $primaryActionIsSale ? 'Vender' : 'Abrir caja' }}
            </a>
        </div>
    @endif

    <nav aria-label="Navegación principal" class="flex-1 space-y-5 overflow-y-auto px-3 py-3">
        <div class="space-y-1">
            <p class="px-4 pb-1 text-xs font-semibold text-slate-500">Operación</p>

            @if(auth()->user()->canAccessModule('dashboard'))
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'sidebar-link-active' : '' }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 13h6V4H4v9zm10 7h6v-9h-6v9zM4 20h6v-3H4v3zm10-13h6V4h-6v3z" /></svg>
                {{ $isAdmin ? 'Resumen' : 'Resumen de ventas' }}
            </a>
            @endif

            @if(auth()->user()->canAccessModule('sales'))
            <a href="{{ route('sales.index') }}" class="sidebar-link {{ request()->routeIs('sales.*') ? 'sidebar-link-active' : '' }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zm3 5h6m-6 4h6" /></svg>
                {{ $isAdmin ? 'Ventas' : 'Mis ventas' }}
            </a>
            @endif

            @if(auth()->user()->canAccessModule('cash'))
                <a href="{{ route('cash-boxes.index') }}" class="sidebar-link {{ request()->routeIs('cash-boxes.*') ? 'sidebar-link-active' : '' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7h16a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm0 0V5a2 2 0 012-2h12v4m0 6h.01" /></svg>
                    Caja
                </a>
            @endif

            @if(auth()->user()->canAccessModule('expenses'))
            <div x-data="{ open: {{ request()->routeIs('expenses.*') ? 'true' : 'false' }} }">
                <button type="button" @click="open = ! open"
                    class="sidebar-link w-full {{ request()->routeIs('expenses.*') ? 'sidebar-link-active' : '' }}"
                    :aria-expanded="open.toString()">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4h16v16H4V4zm4 5h8m-8 4h8m-8 4h5" /></svg>
                    <span class="flex-1 text-left">Gastos</span>
                    <svg class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                </button>
                <div x-cloak x-show="open" x-transition class="ml-5 mt-1 space-y-1 border-l border-slate-200 pl-3">
                    <a href="{{ route('expenses.create') }}" class="sidebar-link {{ request()->routeIs('expenses.create') ? 'sidebar-link-active' : '' }}">Registrar gasto</a>
                    <a href="{{ route('expenses.index') }}" class="sidebar-link {{ request()->routeIs('expenses.index') ? 'sidebar-link-active' : '' }}">Ver gastos</a>
                </div>
            </div>
            @endif

            @if($hasInventoryMenu)
            <div x-data="{ open: {{ request()->routeIs('products.*', 'tickets.*', 'inventory-counts.*') ? 'true' : 'false' }} }">
                <button type="button" @click="open = ! open"
                    class="sidebar-link w-full {{ request()->routeIs('products.*', 'tickets.*', 'inventory-counts.*') ? 'sidebar-link-active' : '' }}"
                    :aria-expanded="open.toString()">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    <span class="flex-1 text-left">Productos</span>
                    <svg class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                </button>
                <div x-cloak x-show="open" x-transition class="ml-5 mt-1 space-y-1 border-l border-slate-200 pl-3">
                    @if(auth()->user()->canAccessModule('products'))
                        <a href="{{ route('products.create') }}" class="sidebar-link {{ request()->routeIs('products.create') ? 'sidebar-link-active' : '' }}">Agregar producto</a>
                        <a href="{{ route('products.index') }}" class="sidebar-link {{ request()->routeIs('products.index') ? 'sidebar-link-active' : '' }}">Ver productos</a>
                    @endif
                    @if(auth()->user()->canAccessModule('inventory'))
                        <a href="{{ route('inventory-counts.index') }}" class="sidebar-link {{ request()->routeIs('inventory-counts.*') ? 'sidebar-link-active' : '' }}">Inventario físico</a>
                    @endif
                    @if(auth()->user()->canAccessModule('tickets'))
                        <a href="{{ route('tickets.index') }}" class="sidebar-link {{ request()->routeIs('tickets.*') ? 'sidebar-link-active' : '' }}">Etiquetas</a>
                    @endif
                </div>
            </div>
            @endif
        </div>

        @if($hasManagementMenu)
            <div class="space-y-1">
                <p class="px-4 pb-1 text-xs font-semibold text-slate-500">Gestión</p>

                @if(auth()->user()->canAccessModule('reports'))
                <a href="{{ route('reports.sales') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'sidebar-link-active' : '' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3" /></svg>
                    Reportes
                </a>
                @endif

                @if(auth()->user()->canAccessModule('users'))
                <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') ? 'sidebar-link-active' : '' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" /></svg>
                    Personal
                </a>
                @endif

                @if(auth()->user()->canAccessModule('business'))
                <a href="{{ route('business.edit') }}" class="sidebar-link {{ request()->routeIs('business.*') ? 'sidebar-link-active' : '' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l7-4 7 4v14M9 10h1m4 0h1m-6 4h1m4 0h1" /></svg>
                    Mi empresa
                </a>
                @endif

                @if(auth()->user()->canAccessModule('audit'))
                <a href="{{ route('audit.index') }}" class="sidebar-link {{ request()->routeIs('audit.*') ? 'sidebar-link-active' : '' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 3v5c0 4.6-2.9 8.1-7 10-4.1-1.9-7-5.4-7-10V6l7-3zm-3 8l2 2 4-4" /></svg>
                    Auditoría
                </a>
                @endif
            </div>
        @endif
    </nav>

    <div class="border-t border-slate-200 p-3">
        <a href="{{ route('profile.edit') }}" class="sidebar-link {{ request()->routeIs('profile.edit') ? 'sidebar-link-active' : '' }}">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 21a8 8 0 00-16 0m8-10a4 4 0 100-8 4 4 0 000 8z" /></svg>
            Mi perfil
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-link w-full text-red-700 hover:bg-red-50 hover:text-red-800">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 17l5-5-5-5m5 5H3m12-9h4a2 2 0 012 2v14a2 2 0 01-2 2h-4" /></svg>
                Cerrar sesión
            </button>
        </form>
    </div>

    <div class="flex items-center gap-3 border-t border-slate-200 bg-slate-50 p-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold uppercase text-brand-800">
            {{ mb_substr(auth()->user()->name, 0, 1) }}
        </span>
        <span class="min-w-0">
            <span class="block truncate text-xs font-semibold text-slate-900">{{ auth()->user()->name }}</span>
            <span class="block text-xs font-medium text-slate-500">
                {{ $isSuperAdmin ? 'Superadministrador' : ($isAdmin ? 'Administrador' : 'Vendedor') }}
            </span>
        </span>
    </div>
</aside>
