<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editar Caja') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form action="{{ route('cash-boxes.update', $cashBox->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Fecha Apertura</label>
                            <input 
                                type="text" 
                                disabled
                                value="{{ $cashBox->opening_date->format('d/m/Y') }}"
                                class="w-full px-4 py-3 border border-gray-300 bg-gray-100 rounded-lg cursor-not-allowed"
                            >
                        </div>

                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Saldo Inicial</label>
                            <input 
                                type="text" 
                                disabled
                                value="S/. {{ number_format($cashBox->opening_balance, 2) }}"
                                class="w-full px-4 py-3 border border-gray-300 bg-gray-100 rounded-lg cursor-not-allowed"
                            >
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-semibold mb-2">Total Entradas</label>
                                <input 
                                    type="text" 
                                    disabled
                                    value="+S/. {{ number_format($cashBox->total_entries, 2) }}"
                                    class="w-full px-4 py-3 border border-green-300 bg-green-50 rounded-lg cursor-not-allowed text-green-700 font-semibold"
                                >
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-semibold mb-2">Total Salidas</label>
                                <input 
                                    type="text" 
                                    disabled
                                    value="-S/. {{ number_format($cashBox->total_exits, 2) }}"
                                    class="w-full px-4 py-3 border border-red-300 bg-red-50 rounded-lg cursor-not-allowed text-red-700 font-semibold"
                                >
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-semibold mb-2">Balance Actual</label>
                                <input 
                                    type="text" 
                                    disabled
                                    value="S/. {{ number_format($cashBox->calculateClosingBalance(), 2) }}"
                                    class="w-full px-4 py-3 border border-indigo-300 bg-indigo-50 rounded-lg cursor-not-allowed text-indigo-700 font-bold text-lg"
                                >
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Observaciones</label>
                            <textarea 
                                name="notes" 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" 
                                rows="4"
                                placeholder="Detalles adicionales"
                            >{{ old('notes', $cashBox->notes) }}</textarea>
                        </div>

                        <div class="flex gap-4">
                            <button type="submit" class="flex-1 px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors font-semibold">
                                Actualizar
                            </button>
                            <a href="{{ route('cash-boxes.index') }}" class="flex-1 px-6 py-3 bg-gray-400 text-white rounded-lg hover:bg-gray-500 transition-colors font-semibold text-center">
                                Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
