<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Detalle de Caja') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-2xl font-bold text-gray-800">
                            Caja {{ $cashBox->status === 'closed' ? 'Cerrada' : 'Abierta' }}
                        </h3>
                        <span class="px-4 py-2 @if($cashBox->status === 'closed') bg-red-100 text-red-800 @else bg-green-100 text-green-800 @endif rounded-lg font-semibold">
                            {{ $cashBox->status === 'closed' ? 'CERRADA' : 'ABIERTA' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <p class="text-gray-600 text-sm">Fecha Apertura</p>
                            <p class="text-xl font-bold text-gray-900">{{ $cashBox->opening_date->format('d/m/Y H:i') }}</p>
                        </div>
                        @if($cashBox->closing_date)
                            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                                <p class="text-gray-600 text-sm">Fecha Cierre</p>
                                <p class="text-xl font-bold text-gray-900">{{ $cashBox->closing_date->format('d/m/Y H:i') }}</p>
                            </div>
                        @endif
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <p class="text-gray-600 text-sm">Saldo Inicial</p>
                            <p class="text-xl font-bold text-blue-600">S/. {{ number_format($cashBox->opening_balance, 2) }}</p>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                            <p class="text-gray-600 text-sm">Total Entradas</p>
                            <p class="text-xl font-bold text-green-600">+S/. {{ number_format($cashBox->total_entries, 2) }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                            <p class="text-gray-600 text-sm">Total Salidas</p>
                            <p class="text-xl font-bold text-red-600">-S/. {{ number_format($cashBox->total_exits, 2) }}</p>
                        </div>
                        <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 p-4 rounded-lg text-white md:col-span-2">
                            <p class="text-indigo-100 text-sm">SALDO FINAL</p>
                            <p class="text-3xl font-bold">S/. {{ number_format($balance, 2) }}</p>
                        </div>
                    </div>

                    <div class="mb-6 rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-700">
                        <strong>Abierta por:</strong> {{ $cashBox->user->name }}
                    </div>

                    @if($cashBox->observations)
                        <div class="mb-6 p-4 bg-blue-50 border-l-4 border-blue-500 rounded">
                            <p class="text-gray-700"><strong>Observaciones:</strong></p>
                            <p class="text-gray-600">{{ $cashBox->observations }}</p>
                        </div>
                    @endif

                    <div class="flex gap-3">
                        <a href="{{ route('cash-boxes.index') }}" class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                            Volver
                        </a>
                        @if($cashBox->status === 'closed')
                            <button onclick="deleteCashBox('{{ $cashBox->id }}')" class="px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                                Eliminar
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Movimientos -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Movimientos Registrados</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white border border-gray-300 rounded-lg">
                            <thead class="bg-gray-100 border-b border-gray-300">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Fecha/Hora</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Tipo</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Concepto</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Descripción</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Monto</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Usuario</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($movements as $movement)
                                    <tr class="hover:bg-gray-50 {{ $movement->status === 'cancelled' ? 'opacity-60' : '' }}">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $movement->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full @if($movement->type === 'entry') bg-green-100 text-green-800 @else bg-red-100 text-red-800 @endif">
                                                {{ $movement->type === 'entry' ? 'Entrada' : 'Salida' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $movement->description }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            {{ $movement->notes ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold @if($movement->type === 'entry') text-green-600 @else text-red-600 @endif">
                                            @if($movement->type === 'entry')
                                                +S/. {{ number_format($movement->amount, 2) }}
                                            @else
                                                -S/. {{ number_format($movement->amount, 2) }}
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $movement->user->name }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="status-pill {{ $movement->status === 'cancelled' ? 'status-danger' : 'status-ok' }}">{{ $movement->status === 'cancelled' ? 'Anulado' : 'Registrado' }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                                            No hay movimientos registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function deleteCashBox(cashBoxId) {
            if (confirm('¿Está seguro de que desea eliminar esta caja? Esta acción no se puede deshacer.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/cash-boxes/${cashBoxId}`;
                form.innerHTML = '@csrf @method("DELETE")';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</x-app-layout>
