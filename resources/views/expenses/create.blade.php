<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Registrar gasto</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @if(session('error'))
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <section class="app-panel overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h3 class="font-bold text-slate-900">Datos del gasto</h3>
                    <p class="mt-1 text-sm text-slate-500">El monto se descontará de la caja compartida de la sucursal.</p>
                </div>

                @if($cashBox)
                    <form method="POST" action="{{ route('expenses.store') }}" class="space-y-5 p-6">
                        @csrf

                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Saldo disponible</p>
                            <p class="mt-1 text-2xl font-black text-slate-900">S/. {{ number_format($availableBalance, 2) }}</p>
                        </div>

                        <div>
                            <x-input-label for="concept" value="Categoría del gasto" />
                            <select id="concept" name="concept" required class="mt-1 block w-full rounded-xl border-slate-200">
                                <option value="">Selecciona una categoría</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category }}" @selected(old('concept') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="amount" value="Monto" />
                            <x-text-input id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required class="mt-1 block w-full" placeholder="0.00" />
                        </div>

                        <div>
                            <x-input-label for="description" value="Descripción (opcional)" />
                            <textarea id="description" name="description" rows="3" maxlength="500" class="mt-1 block w-full rounded-xl border-slate-200" placeholder="Comprobante, proveedor o detalle">{{ old('description') }}</textarea>
                        </div>

                        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                            <a href="{{ route('expenses.index') }}" class="btn-secondary justify-center">Cancelar</a>
                            <button type="submit" class="btn-primary justify-center">Registrar gasto</button>
                        </div>
                    </form>
                @else
                    <div class="p-8 text-center">
                        <p class="font-semibold text-slate-700">La caja de la sucursal está cerrada.</p>
                        <p class="mt-1 text-sm text-slate-500">Un administrador debe abrirla antes de registrar gastos.</p>
                        @if(auth()->user()->isAdministrator())
                            <a href="{{ route('cash-boxes.create') }}" class="btn-primary mt-5">Abrir caja</a>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
