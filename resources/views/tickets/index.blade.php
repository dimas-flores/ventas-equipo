<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tickets y etiquetas para imprenta
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if($errors->any())
                <div class="mb-6 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-6 rounded-lg bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 lg:flex-row">
                    <form method="GET" action="{{ route('tickets.index') }}" class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row">
                        <input type="search" name="search" value="{{ $search }}"
                            placeholder="Buscar producto por nombre o código"
                            class="min-w-0 flex-1 rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <button class="btn-secondary justify-center">Buscar</button>
                        @if($search !== '')
                            <a href="{{ route('tickets.index') }}" class="btn-secondary justify-center">Limpiar</a>
                        @endif
                    </form>
                    <button type="submit" form="ticketForm" id="exportButton" disabled class="btn-primary justify-center disabled:cursor-not-allowed disabled:bg-gray-300">
                        Descargar PDF
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('tickets.pdf') }}" id="ticketForm">
                @csrf
                <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="w-16 px-4 py-3 text-center text-xs font-semibold uppercase text-gray-600">Usar</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Código</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Producto</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-600">Precio</th>
                                    <th class="w-40 px-4 py-3 text-center text-xs font-semibold uppercase text-gray-600">Etiquetas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($products as $product)
                                    <tr class="ticket-row hover:bg-gray-50">
                                        <td class="px-4 py-3 text-center">
                                            <input type="checkbox" class="ticket-selector rounded border-gray-300 text-indigo-600"
                                                aria-label="Seleccionar {{ $product->name }}">
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-gray-700">{{ $product->code }}</td>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $product->name }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right text-sm text-gray-700">S/. {{ number_format($product->sale_price, 2) }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <input type="hidden" name="items[{{ $product->id }}][product_id]" value="{{ $product->id }}" disabled>
                                            <input type="number" name="items[{{ $product->id }}][quantity]" value="1" min="1" max="500" disabled
                                                class="ticket-quantity w-24 rounded-md border-gray-300 text-center disabled:bg-gray-100">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-10 text-center text-gray-500">No se encontraron productos.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t bg-gray-50 p-5">
                        <div>
                            <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                                <input type="checkbox" name="show_price" value="1" checked class="rounded border-gray-300 text-indigo-600">
                                Mostrar precio de venta
                            </label>
                            <p class="mt-1 text-xs text-gray-500"><span id="selectedProducts">0</span> productos · <span id="selectedLabels">0</span> etiquetas seleccionadas</p>
                        </div>
                    </div>
                </div>
            </form>

            <div class="mt-5">{{ $products->links() }}</div>
        </div>
    </div>

    <script>
        const ticketRows = [...document.querySelectorAll('.ticket-row')];
        const exportButton = document.getElementById('exportButton');

        function updateTicketSummary() {
            const selectedRows = ticketRows.filter((row) => row.querySelector('.ticket-selector').checked);
            const labelCount = selectedRows.reduce((total, row) => {
                return total + (Number.parseInt(row.querySelector('.ticket-quantity').value, 10) || 0);
            }, 0);

            document.getElementById('selectedProducts').textContent = selectedRows.length;
            document.getElementById('selectedLabels').textContent = labelCount;
            exportButton.disabled = selectedRows.length === 0 || labelCount < 1 || labelCount > 500;
        }

        ticketRows.forEach((row) => {
            const selector = row.querySelector('.ticket-selector');
            const fields = [...row.querySelectorAll('input[name^="items"]')];
            const quantity = row.querySelector('.ticket-quantity');

            selector.addEventListener('change', () => {
                fields.forEach((field) => field.disabled = !selector.checked);
                row.classList.toggle('bg-indigo-50', selector.checked);
                updateTicketSummary();
            });
            quantity.addEventListener('input', updateTicketSummary);
        });
    </script>
</x-app-layout>
