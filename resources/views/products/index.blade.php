<x-app-layout>
    <x-slot name="header"><h2>Productos</h2></x-slot>

    <div class="mx-auto max-w-7xl space-y-5 p-4 sm:p-6 lg:p-8">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
        @endif

        <section class="app-panel overflow-hidden">
            <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Inventario de productos</h3>
                    <p class="mt-1 text-xs text-slate-500">Busca y ordena por producto, precio o disponibilidad.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($filter === 'low_stock')<a href="{{ route('products.low-stock.pdf') }}" class="btn-secondary">Exportar bajo stock</a>@endif
                    <a href="{{ route('products.create') }}" class="btn-primary">Ingresar compra</a>
                </div>
            </div>

            <div class="border-b border-slate-100 bg-slate-50/50 p-4 sm:px-6">
                <form method="GET" action="{{ route('products.index') }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(220px,2fr)_1fr_1fr_110px_110px_auto] xl:items-end">
                    <div class="relative md:col-span-2 xl:col-span-1">
                        <x-input-label for="search" value="Producto" />
                        <span class="pointer-events-none absolute bottom-0 left-0 flex h-[42px] items-center pl-3.5 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.4-4.4m2.4-5.1a7.5 7.5 0 11-15 0 7.5 7.5 0 0115 0z" /></svg>
                        </span>
                        <input type="search" id="search" name="search" value="{{ $search }}" placeholder="Código, nombre o descripción" class="mt-1 w-full pl-10">
                    </div>
                    <div>
                        <x-input-label for="filter" value="Disponibilidad" />
                        <select id="filter" name="filter" class="mt-1 block w-full">
                            <option value="">Todos</option>
                            <option value="low_stock" @selected($filter === 'low_stock')>Bajo stock</option>
                            <option value="out_of_stock" @selected($filter === 'out_of_stock')>Sin stock</option>
                            <option value="in_stock" @selected($filter === 'in_stock')>Stock disponible</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="sort" value="Ordenar" />
                        <select id="sort" name="sort" class="mt-1 block w-full">
                            <option value="newest" @selected($sort === 'newest')>Más recientes</option>
                            <option value="name" @selected($sort === 'name')>Nombre A–Z</option>
                            <option value="price_asc" @selected($sort === 'price_asc')>Menor precio</option>
                            <option value="price_desc" @selected($sort === 'price_desc')>Mayor precio</option>
                            <option value="stock_asc" @selected($sort === 'stock_asc')>Menor stock</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="min_price" value="Precio desde" />
                        <input id="min_price" name="min_price" type="number" min="0" step="0.01" value="{{ $minPrice }}" class="mt-1 block w-full" placeholder="0.00">
                    </div>
                    <div>
                        <x-input-label for="max_price" value="Precio hasta" />
                        <input id="max_price" name="max_price" type="number" min="0" step="0.01" value="{{ $maxPrice }}" class="mt-1 block w-full" placeholder="0.00">
                    </div>
                    <div class="flex gap-2">
                        <button class="btn-primary flex-1 justify-center">Filtrar</button>
                        <a href="{{ route('products.index') }}" class="btn-secondary justify-center">Limpiar</a>
                    </div>
                </form>
            </div>

            <div id="productsTable">
                @include('products.partials.table', compact('products', 'search', 'filter'))
            </div>
        </section>
    </div>

    <script>
        function editProduct(id) {
            window.location.href = `/products/${id}/edit`;
        }

        function deleteProduct(id) {
            if (! confirm('¿Está seguro de que desea eliminar este producto?')) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/products/${id}`;
            form.innerHTML = '@csrf @method("DELETE")';
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</x-app-layout>
