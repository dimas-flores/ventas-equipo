<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inventarios físicos</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success')) <div class="mb-4 rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div> @endif
            @if(session('error')) <div class="mb-4 rounded bg-red-100 p-4 text-red-800">{{ session('error') }}</div> @endif

            <div class="mb-6 flex items-center justify-between">
                <div><h3 class="text-lg font-semibold">Conteos y ajustes</h3><p class="text-sm text-gray-600">Cada confirmación crea movimientos de inventario auditables.</p></div>
                <a href="{{ route('inventory-counts.create') }}" class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700">+ Iniciar inventario</a>
            </div>

            <div class="overflow-x-auto rounded bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Referencia</th><th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Estado</th><th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Iniciado por</th><th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Fecha</th><th class="px-6 py-3"></th></tr></thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($inventoryCounts as $count)
                            <tr><td class="px-6 py-4 font-medium">{{ $count->reference }}</td><td class="px-6 py-4"><span class="rounded px-2 py-1 text-xs font-semibold {{ $count->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">{{ $count->status === 'completed' ? 'Confirmado' : 'Borrador' }}</span></td><td class="px-6 py-4">{{ $count->startedBy?->name }}</td><td class="px-6 py-4">{{ $count->created_at->format('d/m/Y H:i') }}</td><td class="px-6 py-4 text-right"><a class="text-indigo-600 hover:text-indigo-900" href="{{ route('inventory-counts.show', $count) }}">Ver</a></td></tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">Aún no hay inventarios físicos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $inventoryCounts->links() }}</div>
        </div>
    </div>
</x-app-layout>
