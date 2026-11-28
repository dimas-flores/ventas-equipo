<x-app-layout>
    <x-slot name="header"><h2>Reporte de ventas</h2></x-slot>

    <style>
        .report-table { width: 100%; table-layout: fixed; }
        .report-table th { padding: .75rem 1.25rem; vertical-align: middle; }
        .report-table td { vertical-align: middle; }
        .report-table .text-right { font-variant-numeric: tabular-nums; }
        @media print {
            aside, body > div > div > div > header { display: none !important; }
            body, main { overflow: visible !important; background: #fff !important; }
            .app-panel, .dashboard-stat { box-shadow: none !important; break-inside: avoid; }
        }
    </style>

    <div class="mx-auto max-w-7xl space-y-5 p-4 sm:p-6 lg:p-8">
        <section class="app-panel p-5 sm:p-6 print:hidden">
            <form method="GET" action="{{ route('reports.sales') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <x-input-label for="from" value="Desde" />
                    <x-text-input id="from" name="from" type="date" value="{{ $from->toDateString() }}" class="mt-1 block w-full" />
                </div>
                <div class="flex-1">
                    <x-input-label for="to" value="Hasta" />
                    <x-text-input id="to" name="to" type="date" value="{{ $to->toDateString() }}" class="mt-1 block w-full" />
                </div>
                <button class="btn-primary justify-center">Generar reporte</button>
                <a href="{{ route('reports.sales.pdf', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-secondary justify-center">Descargar PDF</a>
                <button type="button" onclick="window.print()" class="btn-secondary justify-center">Imprimir</button>
            </form>
        </section>

        <div class="hidden print:block">
            <h1 class="text-xl font-bold">Reporte de ventas</h1>
            <p class="text-sm">Del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}</p>
        </div>

        <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="dashboard-stat"><span class="dashboard-stat-label">Total vendido</span><strong class="dashboard-stat-value text-emerald-600">S/. {{ number_format($salesTotal, 2) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Efectivo</span><strong class="dashboard-stat-value">S/. {{ number_format($cashTotal, 2) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Yape</span><strong class="dashboard-stat-value text-violet-700">S/. {{ number_format($yapeTotal, 2) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Plin</span><strong class="dashboard-stat-value text-cyan-700">S/. {{ number_format($plinTotal, 2) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Gastos</span><strong class="dashboard-stat-value text-rose-600">S/. {{ number_format($expenseTotal, 2) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Ventas válidas</span><strong class="dashboard-stat-value">{{ number_format($salesCount) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Ventas anuladas</span><strong class="dashboard-stat-value text-rose-600">{{ number_format($cancelledSalesCount) }}</strong></div>
            <div class="dashboard-stat"><span class="dashboard-stat-label">Monto anulado</span><strong class="dashboard-stat-value text-rose-600">S/. {{ number_format($cancelledSalesTotal, 2) }}</strong></div>
        </section>

        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-800">
            Las ventas anuladas se muestran para control y auditoría. Sus importes no se suman al total vendido ni a los ingresos por medio de pago.
        </p>

        <section class="app-panel overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">A. Conciliación por medio de pago</h3></div>
            <div class="overflow-x-auto">
                <table class="report-table min-w-[900px]">
                    <colgroup><col style="width:22%"><col style="width:14%"><col style="width:16%"><col style="width:13%"><col style="width:17%"><col style="width:18%"></colgroup>
                    <thead><tr><th>Medio</th><th class="text-right">Cobros exitosos</th><th class="text-right">Ingresos</th><th class="text-right">Anuladas</th><th class="text-right">Monto anulado</th><th class="text-right">Ingreso válido</th></tr></thead>
                    <tbody>
                        @foreach($paymentSummary as $row)
                            <tr><td class="px-5 py-3 font-medium">{{ $row->label }}</td><td class="px-5 py-3 text-right">{{ $row->successful_count }}</td><td class="px-5 py-3 text-right">S/. {{ number_format($row->income_total, 2) }}</td><td class="px-5 py-3 text-right text-rose-600">{{ $row->cancelled_count }}</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($row->cancelled_total, 2) }}</td><td class="px-5 py-3 text-right font-bold">S/. {{ number_format($row->income_total, 2) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="border-t-2 border-slate-700 bg-slate-50 font-bold"><td class="px-5 py-3">TOTAL</td><td class="px-5 py-3 text-right">{{ $salesCount }}</td><td class="px-5 py-3 text-right">S/. {{ number_format($salesTotal, 2) }}</td><td class="px-5 py-3 text-right text-rose-600">{{ $cancelledSalesCount }}</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($cancelledSalesTotal, 2) }}</td><td class="px-5 py-3 text-right">S/. {{ number_format($salesTotal, 2) }}</td></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="app-panel overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">B. Resumen diario</h3></div>
            <div class="overflow-x-auto">
                <table class="report-table min-w-[900px]">
                    <colgroup><col style="width:18%"><col style="width:16%"><col style="width:18%"><col style="width:16%"><col style="width:14%"><col style="width:18%"></colgroup>
                    <thead><tr><th>Fecha</th><th class="text-right">Ventas válidas</th><th class="text-right">Ingresos</th><th class="text-right">Gastos</th><th class="text-right">Anuladas</th><th class="text-right">Monto anulado</th></tr></thead>
                    <tbody>
                        @forelse($dailySummary as $row)
                            <tr><td class="px-5 py-3 font-medium">{{ $row->date->format('d/m/Y') }}</td><td class="px-5 py-3 text-right">{{ $row->successful_count }}</td><td class="px-5 py-3 text-right font-bold">S/. {{ number_format($row->income_total, 2) }}</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($row->expense_total, 2) }}</td><td class="px-5 py-3 text-right text-rose-600">{{ $row->cancelled_count }}</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($row->cancelled_total, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No hubo movimientos en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="border-t-2 border-slate-700 bg-slate-50 font-bold"><td class="px-5 py-3">TOTAL</td><td class="px-5 py-3 text-right">{{ $salesCount }}</td><td class="px-5 py-3 text-right">S/. {{ number_format($salesTotal, 2) }}</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($expenseTotal, 2) }}</td><td class="px-5 py-3 text-right text-rose-600">{{ $cancelledSalesCount }}</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($cancelledSalesTotal, 2) }}</td></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="app-panel overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">C. Detalle de ventas</h3></div>
            <div class="overflow-x-auto">
                <table class="report-table min-w-[1050px]">
                    <colgroup><col style="width:5%"><col style="width:15%"><col style="width:14%"><col style="width:12%"><col style="width:16%"><col style="width:17%"><col style="width:10%"><col style="width:11%"></colgroup>
                    <thead><tr><th>#</th><th>Fecha y hora</th><th>Boleta</th><th>Estado</th><th>Vendedor</th><th>Cliente</th><th>Pago</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @forelse($sales as $sale)
                            @php($isCancelled = $sale->status === 'cancelled')
                            <tr class="{{ $isCancelled ? 'bg-rose-50/70' : '' }}">
                                <td class="px-5 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $sale->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 font-mono text-xs font-bold">{{ $sale->formatted_document_number }}</td>
                                <td class="px-5 py-3"><span class="status-pill {{ $isCancelled ? 'status-danger' : 'status-ok' }}">{{ $sale->status_label }}</span></td>
                                <td class="px-5 py-3">{{ $sale->user?->name ?? 'Sin usuario' }}</td>
                                <td class="px-5 py-3">{{ $sale->customer?->name ?? 'Cliente general' }}</td>
                                <td class="px-5 py-3">{{ $sale->payment_method_label }}</td>
                                <td class="px-5 py-3 text-right font-bold {{ $isCancelled ? 'text-rose-600' : '' }}">S/. {{ number_format($sale->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-12 text-center text-slate-500">No hay ventas para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="border-t-2 border-slate-700 bg-slate-50 font-bold"><td colspan="7" class="px-5 py-3">{{ $registeredSalesCount }} registradas · {{ $salesCount }} válidas · {{ $cancelledSalesCount }} anuladas — TOTAL DE INGRESOS VÁLIDOS</td><td class="px-5 py-3 text-right">S/. {{ number_format($salesTotal, 2) }}</td></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="app-panel overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">D. Detalle de gastos</h3></div>
            <div class="overflow-x-auto">
                <table class="report-table min-w-[900px]">
                    <colgroup><col style="width:6%"><col style="width:17%"><col style="width:18%"><col style="width:29%"><col style="width:18%"><col style="width:12%"></colgroup>
                    <thead><tr><th>#</th><th>Fecha y hora</th><th>Concepto</th><th>Descripción</th><th>Registrado por</th><th class="text-right">Monto</th></tr></thead>
                    <tbody>
                        @forelse($expenses as $expense)
                            <tr><td class="px-5 py-3 text-slate-500">{{ $loop->iteration }}</td><td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $expense->created_at->format('d/m/Y H:i') }}</td><td class="px-5 py-3 font-medium">{{ $expense->concept }}</td><td class="px-5 py-3 text-slate-600">{{ $expense->description ?: '—' }}</td><td class="px-5 py-3">{{ $expense->user?->name ?? 'Sin usuario' }}</td><td class="px-5 py-3 text-right font-bold text-rose-600">S/. {{ number_format($expense->amount, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No se registraron gastos en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="border-t-2 border-slate-700 bg-slate-50 font-bold"><td colspan="5" class="px-5 py-3">TOTAL DE GASTOS</td><td class="px-5 py-3 text-right text-rose-600">S/. {{ number_format($expenseTotal, 2) }}</td></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="app-panel overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">E. Ventas por personal</h3></div>
            <div class="overflow-x-auto">
                <table class="report-table min-w-[900px]">
                    <colgroup><col style="width:28%"><col style="width:11%"><col style="width:11%"><col style="width:11%"><col style="width:10%"><col style="width:10%"><col style="width:19%"></colgroup>
                    <thead><tr><th>Vendedor</th><th class="text-right">Válidas</th><th class="text-right">Anuladas</th><th class="text-right">Efectivo</th><th class="text-right">Yape</th><th class="text-right">Plin</th><th class="text-right">Total vendido</th></tr></thead>
                    <tbody>
                        @forelse($salesByStaff as $row)
                            <tr><td class="px-5 py-3 font-medium">{{ $row->user?->name ?? 'Sin usuario' }}</td><td class="px-5 py-3 text-right">{{ $row->successful_count }}</td><td class="px-5 py-3 text-right text-rose-600">{{ $row->cancelled_count }}</td><td class="px-5 py-3 text-right">{{ $row->cash_count }}</td><td class="px-5 py-3 text-right">{{ $row->yape_count }}</td><td class="px-5 py-3 text-right">{{ $row->plin_count }}</td><td class="px-5 py-3 text-right font-bold">S/. {{ number_format($row->sales_total, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Sin ventas en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="border-t-2 border-slate-700 bg-slate-50 font-bold"><td class="px-5 py-3">TOTAL</td><td class="px-5 py-3 text-right">{{ $salesCount }}</td><td class="px-5 py-3 text-right text-rose-600">{{ $cancelledSalesCount }}</td><td class="px-5 py-3 text-right">{{ $paymentSummary->firstWhere('key', 'cash')->successful_count }}</td><td class="px-5 py-3 text-right">{{ $paymentSummary->firstWhere('key', 'yape')->successful_count }}</td><td class="px-5 py-3 text-right">{{ $paymentSummary->firstWhere('key', 'plin')->successful_count }}</td><td class="px-5 py-3 text-right">S/. {{ number_format($salesTotal, 2) }}</td></tr></tfoot>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
