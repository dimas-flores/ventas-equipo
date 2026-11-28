<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Abrir Nueva Caja') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                        Esta apertura habilitará las ventas para todos los vendedores de la sucursal. Solo puede existir una caja abierta a la vez.
                    </div>
                    <form action="{{ route('cash-boxes.store') }}" method="POST">
                        @csrf

                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Saldo Inicial</label>
                            <input 
                                type="number" 
                                name="opening_balance" 
                                step="0.01" 
                                required 
                                value="{{ old('opening_balance') }}"
                                class="w-full px-4 py-3 border @error('opening_balance') border-red-500 @else border-gray-300 @enderror rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" 
                                placeholder="0.00"
                            >
                            @error('opening_balance')
                                <p class="text-red-500 text-sm mt-2">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Observaciones</label>
                            <textarea 
                                name="observations"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" 
                                rows="4"
                                placeholder="Detalles adicionales (opcional)"
                            >{{ old('observations') }}</textarea>
                        </div>

                        <div class="flex gap-4">
                            <button type="submit" class="flex-1 px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors font-semibold">
                                Abrir Caja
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
