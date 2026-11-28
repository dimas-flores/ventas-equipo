<x-app-layout>
    <x-slot name="header">
        <h2>{{ $isAdmin ? 'Resumen general' : 'Panel de ventas' }}</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        <section class="app-panel p-5 sm:p-6">
            <form method="GET" action="{{ route('dashboard') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto_auto] lg:items-end">
                <div>
                    <x-input-label for="from" value="Resumen desde" />
                    <x-text-input id="from" name="from" type="date" value="{{ $from->toDateString() }}" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="to" value="Hasta" />
                    <x-text-input id="to" name="to" type="date" value="{{ $to->toDateString() }}" class="mt-1 block w-full" />
                </div>
                <button class="btn-primary justify-center">Aplicar</button>
                <a href="{{ route('dashboard') }}" class="btn-secondary justify-center">Hoy</a>
            </form>
        </section>

        @if($isAdmin)
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Ventas del periodo</p><p class="dashboard-stat-value text-slate-900">{{ number_format($salesCount) }}</p></div>
                </article>
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Total vendido</p><p class="dashboard-stat-value text-emerald-600">S/. {{ number_format($salesTotal, 2) }}</p></div>
                </article>
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Utilidad bruta</p><p class="dashboard-stat-value text-brand-700">S/. {{ number_format($grossProfit, 2) }}</p></div>
                </article>
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Gastos del periodo</p><p class="dashboard-stat-value text-rose-600">S/. {{ number_format($expenseTotal, 2) }}</p></div>
                </article>
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="dashboard-stat">
                    <div>
                        <p class="dashboard-stat-label">Productos registrados</p>
                        <p class="dashboard-stat-value text-slate-900">{{ number_format($productCount) }}</p>
                    </div>
                    <span class="dashboard-stat-icon bg-blue-50 text-blue-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    </span>
                </article>

                <article class="dashboard-stat">
                    <div>
                        <p class="dashboard-stat-label">Unidades en stock</p>
                        <p class="dashboard-stat-value text-emerald-600">{{ number_format($totalStock) }}</p>
                    </div>
                    <span class="dashboard-stat-icon bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7" /></svg>
                    </span>
                </article>

                <a href="{{ route('products.index', ['filter' => 'low_stock']) }}" class="dashboard-stat transition hover:border-rose-200 hover:bg-rose-50/40">
                    <div>
                        <p class="dashboard-stat-label">Productos con stock bajo</p>
                        <p class="dashboard-stat-value text-rose-600">{{ number_format($lowStockCount) }}</p>
                        <span class="mt-1 block text-xs font-bold text-rose-600">Ver lista →</span>
                    </div>
                    <span class="dashboard-stat-icon bg-rose-50 text-rose-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 4h.01M10.3 4.4L2.8 17.5A2 2 0 004.5 20h15a2 2 0 001.7-2.5L13.7 4.4a2 2 0 00-3.4 0z" /></svg>
                    </span>
                </a>
            </section>

            <section class="app-panel flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Operación rápida</h3>
                    <p class="mt-1 text-sm text-slate-500">Registra nueva mercadería y actualiza el inventario.</p>
                </div>
                <a href="{{ route('products.create') }}" class="btn-secondary">Ingresar compra</a>
            </section>

            <section class="app-panel overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Productos recientes</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Últimos artículos ingresados al inventario.</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-xs font-bold text-brand-700 hover:text-brand-700">Ver productos</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3 sm:px-6">Código</th>
                                <th class="px-5 py-3 sm:px-6">Producto</th>
                                <th class="px-5 py-3 text-right sm:px-6">Precio</th>
                                <th class="px-5 py-3 text-center sm:px-6">Stock</th>
                                <th class="px-5 py-3 text-right sm:px-6"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentProducts as $product)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-500 sm:px-6">{{ $product->code }}</td>
                                    <td class="px-5 py-3 font-semibold text-slate-800 sm:px-6">{{ $product->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-emerald-600 sm:px-6">S/. {{ number_format($product->sale_price, 2) }}</td>
                                    <td class="px-5 py-3 text-center sm:px-6">
                                        <span class="status-pill {{ $product->stock > $product->min_stock ? 'status-ok' : 'status-danger' }}">{{ $product->stock }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-right sm:px-6"><a href="{{ route('products.edit', $product) }}" class="text-xs font-bold text-slate-900 hover:text-brand-700">Editar</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Aún no hay productos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Ventas del periodo</p><p class="dashboard-stat-value text-slate-900">{{ $salesCount }}</p></div>
                    <span class="dashboard-stat-icon bg-blue-50 text-blue-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3" /></svg></span>
                </article>
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Total vendido</p><p class="dashboard-stat-value text-emerald-600">S/. {{ number_format($salesTotal, 2) }}</p></div>
                    <span class="dashboard-stat-icon bg-emerald-50 text-emerald-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m3-9.5c-.7-.9-1.8-1.5-3-1.5-1.7 0-3 1-3 2.5s1.3 2.5 3 2.5 3 1 3 2.5-1.3 2.5-3 2.5c-1.2 0-2.3-.6-3-1.5" /></svg></span>
                </article>
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Utilidad bruta</p><p class="dashboard-stat-value text-violet-600">S/. {{ number_format($grossProfit, 2) }}</p></div>
                    <span class="dashboard-stat-icon bg-violet-50 text-violet-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12l4 4L19 6" /></svg></span>
                </article>
                <article class="dashboard-stat">
                    <div><p class="dashboard-stat-label">Mis gastos del periodo</p><p class="dashboard-stat-value text-rose-600">S/. {{ number_format($expenseTotal, 2) }}</p></div>
                </article>
            </section>

            <section class="app-panel overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                        <div><h3 class="text-base font-bold text-slate-900">Últimas ventas</h3><p class="mt-0.5 text-xs text-slate-500">Tus operaciones más recientes.</p></div>
                        <a href="{{ route('sales.index') }}" class="text-xs font-bold text-brand-700 hover:text-brand-700">Ver historial</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead><tr class="text-[11px] uppercase tracking-wider text-slate-500"><th class="px-5 py-3 sm:px-6">Boleta</th><th class="px-5 py-3 sm:px-6">Cliente</th><th class="px-5 py-3 text-right sm:px-6">Total</th><th class="px-5 py-3 text-right sm:px-6"></th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($recentSales as $sale)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-3 sm:px-6"><span class="block font-mono text-xs font-bold text-slate-900">{{ $sale->formatted_document_number }}</span><span class="text-[11px] text-slate-400">{{ $sale->created_at->format('d/m H:i') }}</span></td>
                                        <td class="px-5 py-3 text-slate-700 sm:px-6">{{ $sale->customer?->name ?? 'Cliente general' }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right font-bold text-emerald-600 sm:px-6">S/. {{ number_format($sale->total, 2) }}</td>
                                        <td class="px-5 py-3 text-right sm:px-6"><a href="{{ route('sales.show', $sale) }}" class="text-xs font-bold text-slate-900 hover:text-brand-700">Ver</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Aún no registraste ventas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
            </section>
        @endif
    </div>
</x-app-layout>
