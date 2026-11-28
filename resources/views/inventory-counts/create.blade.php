<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Iniciar inventario físico</h2></x-slot>
    <div class="py-12"><div class="max-w-3xl mx-auto sm:px-6 lg:px-8"><div class="rounded bg-white p-6 shadow-sm">
        <p class="mb-6 text-gray-600">Se generará un conteo en borrador con todos los productos actuales. Luego podrás registrar la cantidad física y confirmar los ajustes.</p>
        <form method="POST" action="{{ route('inventory-counts.store') }}" class="space-y-5">@csrf
            <div><label class="block text-sm font-medium">Referencia</label><input name="reference" value="{{ old('reference') }}" placeholder="INV-20260924-01 (opcional)" class="mt-1 w-full rounded border-gray-300"><x-input-error :messages="$errors->get('reference')" class="mt-2" /></div>
            <div><label class="block text-sm font-medium">Notas</label><textarea name="notes" rows="4" class="mt-1 w-full rounded border-gray-300">{{ old('notes') }}</textarea><x-input-error :messages="$errors->get('notes')" class="mt-2" /></div>
            <div class="flex gap-3"><a href="{{ route('inventory-counts.index') }}" class="rounded bg-gray-200 px-4 py-2">Cancelar</a><button class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white">Crear conteo</button></div>
        </form>
    </div></div></div>
</x-app-layout>
