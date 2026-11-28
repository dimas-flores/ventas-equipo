<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Conteo {{ $inventoryCount->reference }}</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if(session('success')) <div class="mb-4 rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="mb-4 rounded bg-red-100 p-4 text-red-800">{{ session('error') }}</div> @endif
        <form method="POST" action="{{ route('inventory-counts.update', $inventoryCount) }}">@csrf @method('PUT')
            <div class="mb-4 rounded bg-white p-5 shadow-sm"><label class="block text-sm font-medium">Notas</label><textarea name="notes" rows="2" class="mt-1 w-full rounded border-gray-300">{{ old('notes', $inventoryCount->notes) }}</textarea></div>
            <div class="overflow-x-auto rounded bg-white shadow-sm"><table class="min-w-full divide-y divide-gray-200"><thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Código</th><th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Producto</th><th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Stock del sistema</th><th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Conteo físico</th></tr></thead><tbody class="divide-y divide-gray-200">
                @foreach($inventoryCount->items as $item)
                    <tr><td class="px-6 py-3">{{ $item->product->code }}</td><td class="px-6 py-3">{{ $item->product->name }}</td><td class="px-6 py-3 text-right">{{ $item->theoretical_quantity }}</td><td class="px-6 py-3 text-right"><input type="number" min="0" name="items[{{ $item->id }}][counted_quantity]" value="{{ old('items.'.$item->id.'.counted_quantity', $item->counted_quantity) }}" class="w-28 rounded border-gray-300 text-right"><x-input-error :messages="$errors->get('items.'.$item->id.'.counted_quantity')" class="mt-1" /></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="mt-5 flex gap-3"><a href="{{ route('inventory-counts.index') }}" class="rounded bg-gray-200 px-4 py-2">Volver</a><button class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white">Guardar conteos</button></div>
        </form>
        <form class="mt-3" method="POST" action="{{ route('inventory-counts.complete', $inventoryCount) }}" onsubmit="return confirm('¿Confirmar el inventario? Esto ajustará el stock y no podrá deshacerse desde esta pantalla.');">@csrf<button class="rounded bg-green-600 px-4 py-2 font-semibold text-white">Confirmar y ajustar inventario</button></form>
    </div></div>
</x-app-layout>
