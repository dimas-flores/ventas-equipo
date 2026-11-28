@php($isAdmin = auth()->user()->canAccessModule('products'))

<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead>
            <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                <th class="px-5 py-3 sm:px-6">Código</th>
                <th class="px-5 py-3 sm:px-6">Producto</th>
                @if($isAdmin)<th class="px-5 py-3 text-right sm:px-6">Costo</th>@endif
                <th class="px-5 py-3 text-right sm:px-6">Precio</th>
                <th class="px-5 py-3 text-center sm:px-6">Stock</th>
                @if($filter === 'low_stock')
                    <th class="px-5 py-3 text-center sm:px-6">Mínimo</th>
                    <th class="px-5 py-3 text-center sm:px-6">Faltante</th>
                @endif
                <th class="px-5 py-3 text-right sm:px-6">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($products as $product)
                <tr>
                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-semibold text-slate-600 sm:px-6">{{ $product->code }}</td>
                    <td class="px-5 py-3 sm:px-6">
                        <span class="block font-semibold text-slate-800">{{ $product->name }}</span>
                        @if($product->description)<span class="mt-0.5 block max-w-sm truncate text-xs text-slate-400">{{ $product->description }}</span>@endif
                    </td>
                    @if($isAdmin)<td class="whitespace-nowrap px-5 py-3 text-right text-slate-500 sm:px-6">S/. {{ number_format($product->purchase_price, 2) }}</td>@endif
                    <td class="whitespace-nowrap px-5 py-3 text-right font-bold text-emerald-600 sm:px-6">S/. {{ number_format($product->sale_price, 2) }}</td>
                    <td class="px-5 py-3 text-center sm:px-6">
                        <span class="status-pill {{ $product->stock > $product->min_stock ? 'status-ok' : 'status-danger' }}">{{ $product->stock }}</span>
                    </td>
                    @if($filter === 'low_stock')
                        <td class="px-5 py-3 text-center font-semibold text-slate-600 sm:px-6">{{ $product->min_stock }}</td>
                        <td class="px-5 py-3 text-center font-bold text-rose-600 sm:px-6">{{ max(0, $product->min_stock - $product->stock) }}</td>
                    @endif
                    <td class="whitespace-nowrap px-5 py-3 text-right text-xs font-bold sm:px-6">
                        @can('update', $product)
                            <button type="button" onclick="editProduct('{{ $product->id }}')" class="text-slate-900 hover:text-brand-700">Editar</button>
                            <button type="button" onclick="deleteProduct('{{ $product->id }}')" class="ml-3 text-red-600 hover:text-red-800">Eliminar</button>
                        @else
                            <span class="text-slate-400">—</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ ($isAdmin ? 6 : 5) + ($filter === 'low_stock' ? 2 : 0) }}" class="px-6 py-12 text-center text-sm text-slate-500">No se encontraron productos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($products->hasPages())
    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $products->links() }}</div>
@endif
