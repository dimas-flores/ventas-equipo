<x-app-layout>
    @php($isAdmin = auth()->user()->isAdministrator())
    <x-slot name="header"><h2>{{ auth()->user()->isAdministrator() ? 'Ventas' : 'Mis ventas' }}</h2></x-slot>

    <div class="mx-auto max-w-7xl space-y-5 p-4 sm:p-6 lg:p-8">
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
        @endif

        <section class="app-panel overflow-hidden">
            <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Historial de ventas</h3>
                    <p class="mt-1 text-xs text-slate-500">Consulta boletas y abre el detalle cuando lo necesites.</p>
                </div>
                <a href="{{ route('sales.create') }}" class="btn-primary">Nueva venta</a>
            </div>

            <form method="GET" action="{{ route('sales.index') }}" class="grid gap-3 border-b border-slate-100 bg-slate-50/60 p-5 sm:grid-cols-2 sm:px-6 lg:grid-cols-[1fr_1fr_auto_auto] lg:items-end">
                <div>
                    <x-input-label for="from" value="Desde" />
                    <x-text-input id="from" name="from" type="date" value="{{ $from }}" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="to" value="Hasta" />
                    <x-text-input id="to" name="to" type="date" value="{{ $to }}" class="mt-1 block w-full" />
                </div>
                <button class="btn-primary justify-center">Filtrar</button>
                <a href="{{ route('sales.index') }}" class="btn-secondary justify-center">Limpiar</a>
            </form>
            @error('from')<p class="px-6 pt-3 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            @error('to')<p class="px-6 pt-3 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3 sm:px-6">Boleta</th>
                            <th class="px-5 py-3 sm:px-6">Fecha</th>
                            <th class="px-5 py-3 sm:px-6">Cliente</th>
                            @if(auth()->user()->isAdministrator())<th class="px-5 py-3 sm:px-6">Vendedor</th>@endif
                            <th class="px-5 py-3 text-right sm:px-6">Total</th>
                            <th class="px-5 py-3 text-center sm:px-6">Estado</th>
                            <th class="px-5 py-3 text-right sm:px-6">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sales as $sale)
                            <tr class="{{ $sale->status === 'cancelled' ? 'bg-red-50/50' : ($sale->has_pending_cancellation ? 'bg-amber-50/60' : '') }}">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-bold text-slate-900 sm:px-6">{{ $sale->formatted_document_number }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500 sm:px-6">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 font-medium text-slate-700 sm:px-6">{{ $sale->customer?->name ?? 'Cliente general' }}</td>
                                @if(auth()->user()->isAdministrator())<td class="px-5 py-3 text-slate-500 sm:px-6">{{ $sale->user?->name }}</td>@endif
                                <td class="whitespace-nowrap px-5 py-3 text-right font-bold {{ $sale->status === 'cancelled' ? 'text-slate-400 line-through' : 'text-emerald-600' }} sm:px-6">S/. {{ number_format($sale->total, 2) }}</td>
                                <td class="px-5 py-3 text-center sm:px-6">
                                    <span class="status-pill {{ $sale->status === 'cancelled' ? 'status-danger' : ($sale->has_pending_cancellation ? 'border border-amber-200 bg-amber-50 text-amber-700' : 'status-ok') }}">{{ $sale->status_label }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-xs font-bold sm:px-6">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-slate-900 hover:text-brand-700">Ver</a>
                                    @if($sale->status === 'completed')
                                        @if(! $sale->has_pending_cancellation)
                                            @can('update', $sale)
                                                <a href="{{ route('sales.edit', $sale) }}" class="ml-3 text-blue-700 hover:text-blue-900">Editar</a>
                                            @endcan
                                        @endif
                                        @can('delete', $sale)
                                            @if($sale->has_pending_cancellation)
                                                <button type="button" data-reason="{{ $sale->cancellation_reason }}" onclick="cancelSale({{ $sale->id }}, this.dataset.reason, true)" class="ml-3 text-amber-700 hover:text-amber-900">Autorizar anulación</button>
                                            @else
                                                <button type="button" onclick="cancelSale({{ $sale->id }}, '', false)" class="ml-3 text-red-600 hover:text-red-800">{{ $isAdmin ? 'Anular' : 'Solicitar anulación' }}</button>
                                            @endif
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->isAdministrator() ? 7 : 6 }}" class="px-6 py-12 text-center text-sm text-slate-500">No hay ventas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sales->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $sales->links() }}</div>
            @endif
        </section>
    </div>

    <script>
        function cancelSale(saleId, currentReason = '', authorize = false) {
            const reason = prompt(authorize ? 'Motivo registrado para la anulación:' : 'Motivo de la anulación:', currentReason || '');
            if (reason === null) return;
            if (! reason.trim()) {
                alert('Debes indicar el motivo de la anulación.');
                return;
            }
            const message = authorize
                ? '¿Autorizar esta anulación? Se restaurará el stock y se descontará la venta de caja.'
                : @json($isAdmin
                    ? '¿Anular esta venta? Se restaurará el stock y se descontará la venta de caja.'
                    : '¿Enviar la solicitud de anulación al administrador?');
            if (! confirm(message)) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/sales/${saleId}`;
            form.innerHTML = '@csrf @method("DELETE")';
            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'cancellation_reason';
            reasonInput.value = reason.trim();
            form.appendChild(reasonInput);
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</x-app-layout>
