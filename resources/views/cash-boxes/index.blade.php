<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Gestión de Caja') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Mensajes -->
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('warning'))
                <div class="mb-4 p-4 bg-yellow-100 border border-yellow-400 text-yellow-700 rounded-lg">
                    {{ session('warning') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Caja Actual -->
            @if($currentCashBox)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-6">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-800">Caja de la sucursal</h3>
                                <p class="mt-1 text-sm text-gray-500">Abierta por {{ $currentCashBox->user->name }}. Todos los vendedores registran aquí sus operaciones.</p>
                            </div>
                            <span class="px-4 py-2 bg-green-100 text-green-800 rounded-lg font-semibold">
                                ABIERTA
                            </span>
                        </div>

                        <!-- Datos de la caja -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                                <p class="text-gray-600 text-sm">Fecha Apertura</p>
                                <p class="text-xl font-bold text-gray-900">{{ $currentCashBox->opening_date->format('d/m/Y H:i') }}</p>
                            </div>
                            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                                <p class="text-gray-600 text-sm">Saldo Inicial</p>
                                <p class="text-xl font-bold text-blue-600">S/. {{ number_format($currentCashBox->opening_balance, 2) }}</p>
                            </div>
                            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                                <p class="text-gray-600 text-sm">Total Entradas</p>
                                <p class="text-xl font-bold text-green-600">+S/. {{ number_format($currentCashBox->total_entries, 2) }}</p>
                            </div>
                            <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                                <p class="text-gray-600 text-sm">Total Salidas</p>
                                <p class="text-xl font-bold text-red-600">-S/. {{ number_format($currentCashBox->total_exits, 2) }}</p>
                            </div>
                        </div>

                        <!-- Balance Actual -->
                        <div class="bg-gradient-to-r from-indigo-500 to-indigo-600 p-6 rounded-lg mb-6 text-white">
                            <p class="text-indigo-100 text-sm">BALANCE ACTUAL</p>
                            <p class="text-4xl font-bold">S/. {{ number_format($balance, 2) }}</p>
                        </div>

                        <!-- Acciones del turno -->
                        <div class="mb-6 flex flex-wrap gap-3">
                            @if(auth()->user()->isAdministrator())
                                <button onclick="abrirFormularioEntrada()" class="btn-secondary">
                                    Entrada manual
                                </button>
                            @endif

                            @can('update', $currentCashBox)
                                <a href="{{ route('cash-boxes.edit', $currentCashBox->id) }}" class="btn-secondary">
                                    Editar
                                </a>
                            @endcan

                            <button onclick="cerrarCaja('{{ $currentCashBox->id }}')" class="btn-secondary">
                                Cerrar caja
                            </button>
                        </div>

                        <!-- Movimientos Recientes -->
                        <div class="border-t border-gray-200 pt-6">
                            <h4 class="text-lg font-semibold text-gray-800 mb-4">Movimientos Recientes</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full bg-white border border-gray-300 rounded-lg">
                                    <thead class="bg-gray-100 border-b border-gray-300">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Hora</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Tipo</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Concepto</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Monto</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Usuario</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @forelse($movements as $movement)
                                            <tr class="hover:bg-gray-50 {{ $movement->status === 'cancelled' ? 'opacity-60' : '' }}">
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                                    {{ $movement->created_at->format('H:i:s') }}
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full @if($movement->type === 'entry') bg-green-100 text-green-800 @else bg-red-100 text-red-800 @endif">
                                                        {{ $movement->type === 'entry' ? 'Entrada' : 'Salida' }}
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-700">{{ $movement->description }}</td>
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
                                                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                                    No hay movimientos registrados aún.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <!-- No hay caja abierta -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 text-center">
                        <p class="text-gray-600 text-lg mb-2">La caja de la sucursal está cerrada.</p>
                        <p class="mb-4 text-sm text-gray-500">Ábrela una sola vez para habilitar las ventas de todos los vendedores.</p>
                        <a href="{{ route('cash-boxes.create') }}" class="inline-block px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
                            + Abrir Nueva Caja
                        </a>
                    </div>
                </div>
            @endif

            <!-- Cajas Cerradas -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Historial de Cajas Cerradas</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white border border-gray-300 rounded-lg">
                            <thead class="bg-gray-100 border-b border-gray-300">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Apertura</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Cierre</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Saldo Inicial</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Entradas</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Salidas</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Saldo Final</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Abierta por</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($closedCashBoxes as $cashBox)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $cashBox->opening_date->format('d/m/Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            {{ $cashBox->closing_date->format('d/m/Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">S/. {{ number_format($cashBox->opening_balance, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-semibold">+S/. {{ number_format($cashBox->total_entries, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-semibold">-S/. {{ number_format($cashBox->total_exits, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600">
                                            S/. {{ number_format($cashBox->closing_balance, 2) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">{{ $cashBox->user->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <a href="{{ route('cash-boxes.show', $cashBox->id) }}" class="text-indigo-600 hover:text-indigo-900">
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                                            No hay cajas cerradas aún.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($closedCashBoxes->hasPages())
                        <div class="mt-4">
                            {{ $closedCashBoxes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Entrada -->
    <div id="modalEntrada" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Registrar Entrada</h3>
            <form id="formEntrada" onsubmit="registrarEntrada(event)">
                @csrf
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Concepto</label>
                    <input type="text" name="concept" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Ej: Venta directa">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Monto</label>
                    <input type="number" name="amount" step="0.01" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="0.00">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Descripción</label>
                    <textarea name="description" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" rows="3" placeholder="Detalles adicionales (opcional)"></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                        Guardar
                    </button>
                    <button type="button" onclick="cerrarModal('modalEntrada')" class="flex-1 px-4 py-2 bg-gray-400 text-white rounded-lg hover:bg-gray-500 transition-colors">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function abrirFormularioEntrada() {
        document.getElementById('modalEntrada').classList.remove('hidden');
    }

    function cerrarModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    // Función unificada para obtener el Token
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function registrarEntrada(event) {
        event.preventDefault();
        const form = event.target;
        const formData = new FormData(form);

        fetch('{{ route("cash-boxes.register-entry") }}', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getCsrfToken(), // Se agrega el token correctamente
            },
            body: formData,
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Entrada registrada exitosamente');
                cerrarModal('modalEntrada');
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Error de validación detectado')); 
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión al registrar la entrada');
        });
    }

    function cerrarCaja(cajaId) {
        if (confirm('¿Está seguro de que desea cerrar esta caja? Esta acción no se puede deshacer.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/cash-boxes/${cajaId}/close`;
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = getCsrfToken();
            form.appendChild(csrfInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
</x-app-layout>
