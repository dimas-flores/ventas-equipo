<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Gastos</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            <section class="app-panel overflow-hidden">
                <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h3 class="font-bold text-slate-900">Historial de gastos</h3>
                        <p class="mt-1 text-sm text-slate-500">Salidas de caja por compras y gastos operativos.</p>
                    </div>
                    <a href="{{ route('expenses.create') }}" class="btn-primary justify-center">Registrar gasto</a>
                </div>

                <form method="GET" action="{{ route('expenses.index') }}" class="flex gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4 sm:px-6">
                    <input type="search" name="search" value="{{ request('search') }}" class="min-w-0 flex-1 rounded-xl border-slate-200" placeholder="Buscar por categoría o descripción">
                    <button class="btn-secondary">Buscar</button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-[900px] table-fixed">
                        @if(auth()->user()->isAdministrator())
                            <colgroup><col class="w-[18%]"><col class="w-[18%]"><col class="w-[32%]"><col class="w-[18%]"><col class="w-[14%]"></colgroup>
                        @else
                            <colgroup><col class="w-[20%]"><col class="w-[22%]"><col class="w-[43%]"><col class="w-[15%]"></colgroup>
                        @endif
                        <thead>
                            <tr>
                                <th class="px-5 py-3 text-left sm:px-6">Fecha</th>
                                <th class="px-5 py-3 text-left sm:px-6">Categoría</th>
                                <th class="px-5 py-3 text-left sm:px-6">Descripción</th>
                                @if(auth()->user()->isAdministrator())<th class="px-5 py-3 text-left sm:px-6">Usuario</th>@endif
                                <th class="px-5 py-3 text-right sm:px-6">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $expense)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 text-sm text-slate-600 sm:px-6">{{ $expense->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-3 align-top text-sm font-semibold text-slate-900 sm:px-6">{{ $expense->concept }}</td>
                                    <td class="break-words px-5 py-3 align-top text-sm text-slate-600 sm:px-6">{{ $expense->description ?: 'Sin detalle' }}</td>
                                    @if(auth()->user()->isAdministrator())<td class="px-5 py-3 align-top text-sm text-slate-600 sm:px-6">{{ $expense->user->name }}</td>@endif

                                    <td class="whitespace-nowrap px-5 py-3 text-right text-sm font-bold text-red-600 sm:px-6">- S/. {{ number_format($expense->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ auth()->user()->isAdministrator() ? 5 : 4 }}" class="px-6 py-12 text-center text-sm text-slate-500">Todavía no hay gastos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="mt-5">{{ $expenses->links() }}</div>
        </div>
    </div>
</x-app-layout>
