<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de ventas</title>
    <style>
        @page { margin: 28px 30px 30px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 7.5px; }
        h1, h2, p { margin: 0; }
        .report-header { width: 100%; margin-bottom: 10px; border: 1px solid #d5dbe3; border-top: 4px solid #b88922; border-collapse: collapse; }
        .report-header td { padding: 14px; vertical-align: middle; }
        .logo-cell { width: 15%; text-align: center; }
        .logo { max-width: 76px; max-height: 66px; }
        .eyebrow { margin-bottom: 5px; color: #9a6800; font-size: 7px; font-weight: bold; letter-spacing: 1.3px; text-transform: uppercase; }
        h1 { color: #111827; font-size: 19px; }
        .company-meta { margin-top: 8px; color: #64748b; line-height: 1.6; }
        .company-meta strong { color: #1f2937; }
        .summary { width: 100%; margin-bottom: 10px; border-collapse: separate; border-spacing: 4px; table-layout: fixed; }
        .summary td { width: 25%; padding: 8px; color: #fff; vertical-align: top; }
        .summary .navy { background: #1f2937; }
        .summary .green { background: #07533f; }
        .summary .blue { background: #284494; }
        .summary .cyan { background: #155e75; }
        .summary .red { background: #8b2222; }
        .summary .gold { background: #8b3e0d; }
        .summary .purple { background: #3c358c; }
        .summary .label { font-size: 6px; opacity: .78; text-transform: uppercase; }
        .summary .value { margin-top: 4px; font-size: 11px; font-weight: bold; }
        .notice { margin: 3px 0 10px; border-left: 3px solid #b88922; background: #fff8e8; padding: 7px 9px; color: #724b00; }
        .section { margin-top: 11px; }
        .section-title { margin-bottom: 6px; background: #111827; padding: 7px 8px; color: #fff; font-size: 8.5px; font-weight: bold; letter-spacing: .6px; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data thead { display: table-header-group; }
        table.data th { border-bottom: 2px solid #b88922; background: #3d485a; padding: 5px 4px; color: #fff; font-size: 5.8px; text-align: left; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #d9dee5; padding: 5px 4px; vertical-align: top; overflow-wrap: break-word; }
        table.data tbody tr:nth-child(even) td { background: #f6f7f9; }
        table.data tbody tr.cancelled td { background: #fff0f0; color: #991b1b; }
        table.data tfoot td { border-top: 2px solid #111827; border-bottom: 0; background: #eef0f3; font-weight: bold; }
        .number { text-align: right !important; white-space: nowrap; }
        .center { text-align: center !important; }
        .danger { color: #b91c1c; font-weight: bold; }
        .status { font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .empty { padding: 12px !important; color: #64748b; text-align: center; }
        .page-break { page-break-before: always; }
        .footer { position: fixed; right: 0; bottom: -17px; left: 0; color: #94a3b8; font-size: 6px; text-align: right; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="footer">Generado el {{ now()->format('d/m/Y H:i') }} · Página <span class="page-number"></span></div>

    <table class="report-header">
        <tr>
            @if($businessLogoDataUri)
                <td class="logo-cell"><img src="{{ $businessLogoDataUri }}" alt="Logo" class="logo"></td>
            @endif
            <td>
                <div class="eyebrow">{{ $business?->name ?? config('app.name', 'DevVentas') }} · Reporte comercial</div>
                <h1>Reporte de ventas</h1>
                <div class="company-meta">
                    <strong>Periodo:</strong> {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}
                    &nbsp;&nbsp; <strong>Días:</strong> {{ (int) $from->diffInDays($to) + 1 }}
                    @if($business?->nit_ruc)&nbsp;&nbsp; <strong>RUC:</strong> {{ $business->nit_ruc }}@endif
                    @if($business?->address)<br><strong>Dirección:</strong> {{ $business->address }}@if($business?->district), {{ $business->district }}@endif @if($business?->province), {{ $business->province }}@endif @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td class="green"><div class="label">Total vendido</div><div class="value">S/. {{ number_format($salesTotal, 2) }}</div></td>
            <td class="navy"><div class="label">Efectivo</div><div class="value">S/. {{ number_format($cashTotal, 2) }}</div></td>
            <td class="blue"><div class="label">Yape</div><div class="value">S/. {{ number_format($yapeTotal, 2) }}</div></td>
            <td class="cyan"><div class="label">Plin</div><div class="value">S/. {{ number_format($plinTotal, 2) }}</div></td>
        </tr>
        <tr>
            <td class="red"><div class="label">Gastos</div><div class="value">S/. {{ number_format($expenseTotal, 2) }}</div></td>
            <td class="green"><div class="label">Ventas válidas</div><div class="value">{{ number_format($salesCount) }}</div></td>
            <td class="purple"><div class="label">Ventas anuladas</div><div class="value">{{ number_format($cancelledSalesCount) }}</div></td>
            <td class="gold"><div class="label">Monto anulado</div><div class="value">S/. {{ number_format($cancelledSalesTotal, 2) }}</div></td>
        </tr>
    </table>

    <div class="notice">Las ventas anuladas son informativas y no incrementan el total vendido ni los ingresos válidos.</div>

    <div class="section">
        <div class="section-title">A. Conciliación por medio de pago</div>
        <table class="data">
            <colgroup><col style="width:24%"><col style="width:15%"><col style="width:17%"><col style="width:13%"><col style="width:16%"><col style="width:15%"></colgroup>
            <thead><tr><th>Medio</th><th class="number">Cobros exitosos</th><th class="number">Ingresos</th><th class="number">Anuladas</th><th class="number">Monto anulado</th><th class="number">Ingreso válido</th></tr></thead>
            <tbody>
                @foreach($paymentSummary as $row)
                    <tr><td>{{ $row->label }}</td><td class="number">{{ $row->successful_count }}</td><td class="number">S/. {{ number_format($row->income_total, 2) }}</td><td class="number danger">{{ $row->cancelled_count }}</td><td class="number danger">S/. {{ number_format($row->cancelled_total, 2) }}</td><td class="number"><strong>S/. {{ number_format($row->income_total, 2) }}</strong></td></tr>
                @endforeach
            </tbody>
            <tfoot><tr><td>TOTAL</td><td class="number">{{ $salesCount }}</td><td class="number">S/. {{ number_format($salesTotal, 2) }}</td><td class="number danger">{{ $cancelledSalesCount }}</td><td class="number danger">S/. {{ number_format($cancelledSalesTotal, 2) }}</td><td class="number">S/. {{ number_format($salesTotal, 2) }}</td></tr></tfoot>
        </table>
    </div>

    <div class="section">
        <div class="section-title">B. Resumen diario</div>
        <table class="data">
            <colgroup><col style="width:18%"><col style="width:16%"><col style="width:18%"><col style="width:16%"><col style="width:14%"><col style="width:18%"></colgroup>
            <thead><tr><th>Fecha</th><th class="number">Ventas válidas</th><th class="number">Ingresos</th><th class="number">Gastos</th><th class="number">Anuladas</th><th class="number">Monto anulado</th></tr></thead>
            <tbody>
                @forelse($dailySummary as $row)
                    <tr><td>{{ $row->date->format('d/m/Y') }}</td><td class="number">{{ $row->successful_count }}</td><td class="number">S/. {{ number_format($row->income_total, 2) }}</td><td class="number danger">S/. {{ number_format($row->expense_total, 2) }}</td><td class="number danger">{{ $row->cancelled_count }}</td><td class="number danger">S/. {{ number_format($row->cancelled_total, 2) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="empty">No hubo movimientos en este periodo.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><td>TOTAL</td><td class="number">{{ $salesCount }}</td><td class="number">S/. {{ number_format($salesTotal, 2) }}</td><td class="number danger">S/. {{ number_format($expenseTotal, 2) }}</td><td class="number danger">{{ $cancelledSalesCount }}</td><td class="number danger">S/. {{ number_format($cancelledSalesTotal, 2) }}</td></tr></tfoot>
        </table>
    </div>

    <div class="section page-break">
        <div class="section-title">C. Detalle de ventas</div>
        <table class="data">
            <colgroup><col style="width:4%"><col style="width:15%"><col style="width:14%"><col style="width:10%"><col style="width:17%"><col style="width:18%"><col style="width:10%"><col style="width:12%"></colgroup>
            <thead><tr><th>#</th><th>Fecha y hora</th><th>Boleta</th><th>Estado</th><th>Vendedor</th><th>Cliente</th><th>Pago</th><th class="number">Total</th></tr></thead>
            <tbody>
                @forelse($sales as $sale)
                    @php($isCancelled = $sale->status === 'cancelled')
                    <tr class="{{ $isCancelled ? 'cancelled' : '' }}">
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $sale->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $sale->formatted_document_number }}</td>
                        <td class="status">{{ $sale->status_label }}</td>
                        <td>{{ $sale->user?->name ?? 'Sin usuario' }}</td>
                        <td>{{ $sale->customer?->name ?? 'Cliente general' }}</td>
                        <td>{{ $sale->payment_method_label }}</td>
                        <td class="number {{ $isCancelled ? 'danger' : '' }}">S/. {{ number_format($sale->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No hay ventas para mostrar.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><td colspan="7">{{ $registeredSalesCount }} REGISTRADAS · {{ $salesCount }} VÁLIDAS · {{ $cancelledSalesCount }} ANULADAS — TOTAL DE INGRESOS VÁLIDOS</td><td class="number">S/. {{ number_format($salesTotal, 2) }}</td></tr></tfoot>
        </table>
    </div>

    <div class="section">
        <div class="section-title">D. Detalle de gastos</div>
        <table class="data">
            <colgroup><col style="width:5%"><col style="width:16%"><col style="width:18%"><col style="width:31%"><col style="width:18%"><col style="width:12%"></colgroup>
            <thead><tr><th>#</th><th>Fecha y hora</th><th>Concepto</th><th>Descripción</th><th>Registrado por</th><th class="number">Monto</th></tr></thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr><td>{{ $loop->iteration }}</td><td>{{ $expense->created_at->format('d/m/Y H:i') }}</td><td>{{ $expense->concept }}</td><td>{{ $expense->description ?: '—' }}</td><td>{{ $expense->user?->name ?? 'Sin usuario' }}</td><td class="number danger">S/. {{ number_format($expense->amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="empty">No se registraron gastos en este periodo.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><td colspan="5">TOTAL DE GASTOS</td><td class="number danger">S/. {{ number_format($expenseTotal, 2) }}</td></tr></tfoot>
        </table>
    </div>

    <div class="section">
        <div class="section-title">E. Ventas por personal</div>
        <table class="data">
            <colgroup><col style="width:28%"><col style="width:11%"><col style="width:11%"><col style="width:11%"><col style="width:10%"><col style="width:10%"><col style="width:19%"></colgroup>
            <thead><tr><th>Vendedor</th><th class="number">Válidas</th><th class="number">Anuladas</th><th class="number">Efectivo</th><th class="number">Yape</th><th class="number">Plin</th><th class="number">Total vendido</th></tr></thead>
            <tbody>
                @forelse($salesByStaff as $row)
                    <tr><td>{{ $row->user?->name ?? 'Sin usuario' }}</td><td class="number">{{ $row->successful_count }}</td><td class="number danger">{{ $row->cancelled_count }}</td><td class="number">{{ $row->cash_count }}</td><td class="number">{{ $row->yape_count }}</td><td class="number">{{ $row->plin_count }}</td><td class="number"><strong>S/. {{ number_format($row->sales_total, 2) }}</strong></td></tr>
                @empty
                    <tr><td colspan="7" class="empty">Sin ventas en este periodo.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><td>TOTAL</td><td class="number">{{ $salesCount }}</td><td class="number danger">{{ $cancelledSalesCount }}</td><td class="number">{{ $paymentSummary->firstWhere('key', 'cash')->successful_count }}</td><td class="number">{{ $paymentSummary->firstWhere('key', 'yape')->successful_count }}</td><td class="number">{{ $paymentSummary->firstWhere('key', 'plin')->successful_count }}</td><td class="number">S/. {{ number_format($salesTotal, 2) }}</td></tr></tfoot>
        </table>
    </div>
</body>
</html>
