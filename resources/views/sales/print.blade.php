<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sale->formatted_document_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px 0 32px; background: #eef2f7; color: #000; font-family: Arial, sans-serif; }
        .receipt { width: 80mm; margin: 0 auto; padding: 3mm 4mm 2mm; background: #fff; color: #000; font-family: Arial, Helvetica, sans-serif; font-size: 12px; font-weight: 600; line-height: 1.32; }
        .center { text-align: center; }
        .logo { display: block; max-width: 36mm; max-height: 20mm; margin: 0 auto 2mm; object-fit: contain; }
        h1 { margin: 0; font-size: 16px; font-weight: 800; text-transform: uppercase; }
        p { margin: 1mm 0; }
        .document { margin: 3mm 0; padding: 2mm; border: 1px solid #000; text-align: center; font-weight: bold; }
        .document strong { display: block; margin-top: 1mm; font-size: 13px; }
        .row { display: flex; justify-content: space-between; gap: 3mm; margin: 1mm 0; }
        .row span:last-child { text-align: right; }
        .divider { overflow: hidden; margin: 2mm 0; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 1.5mm .5mm; vertical-align: top; text-align: left; }
        th { border-bottom: 1px solid #000; font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .qty { width: 11mm; text-align: center; }
        .amount { width: 22mm; text-align: right; }
        .unit-price { font-size: 10px; font-weight: 600; }
        .summary { margin-top: 2mm; padding-top: 1mm; border-top: 1px solid #000; }
        .total { margin-top: 1.5mm; font-size: 13px; font-weight: bold; }
        footer { margin-top: 3mm; text-align: center; font-size: 10.5px; font-weight: 600; }
        .actions { display: flex; width: 80mm; margin: 14px auto 0; gap: 10px; }
        .actions button { flex: 1; border: 0; border-radius: 10px; padding: 12px 14px; cursor: pointer; font-weight: bold; }
        .print { background: #071a2f; color: #fff; }
        .close { background: #fff; color: #334155; border: 1px solid #cbd5e1 !important; }
        body.embedded { padding: 0; background: #fff; }
        body.embedded .receipt { margin: 0 auto; }
        @media print {
            @page { margin: 0 !important; }
            html, body { width: 80mm !important; margin: 0 !important; padding: 0 !important; }
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .actions { display: none; }
            .receipt { width: 80mm !important; margin: 0 !important; }
        }
    </style>
</head>
<body class="{{ request()->boolean('embedded') ? 'embedded' : '' }}">
    @php
        $subtotal = max(0, (float) $sale->total - (float) $sale->tax);
        $businessLocation = collect([$business?->district, $business?->province, $business?->department])->filter()->implode(', ');
        $businessPhones = collect([$business?->phone, $business?->mobile])->filter()->implode(' / ');
        $customerDocument = $sale->customer?->document_id;
        $showCustomerDocument = $customerDocument && ! str_starts_with($customerDocument, 'ANON-') && $customerDocument !== 'CONSUMIDOR-FINAL';
    @endphp

    <main id="receipt" class="receipt">
        <header class="center">
            @if($business?->logo)
                <img src="{{ route('business.logo') }}?v={{ $business->updated_at?->timestamp }}" alt="Logo" class="logo">
            @endif
            <h1>{{ $business?->name ?? config('app.name', 'DevVentas') }}</h1>
            @if($business?->business_activity)<p>{{ $business->business_activity }}</p>@endif
            @if($businessLocation)<p>{{ $businessLocation }}</p>@endif
            @if($business?->address)<p>{{ $business->address }}</p>@endif
            @if($business?->nit_ruc)<p>RUC: {{ $business->nit_ruc }}</p>@endif
            @if($businessPhones)<p>Tel: {{ $businessPhones }}</p>@endif
        </header>

        <div class="document">
            BOLETA DE VENTA ELECTRÓNICA
            <strong>{{ $sale->formatted_document_number }}</strong>
            @if($sale->status === 'cancelled')
                <strong>*** DOCUMENTO ANULADO ***</strong>
            @endif
        </div>

        <div class="row"><span>Fecha:</span><span>{{ $sale->created_at->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Cliente:</span><span>{{ $sale->customer?->name ?? 'Cliente general' }}</span></div>
        @if($showCustomerDocument)<div class="row"><span>Documento:</span><span>{{ $customerDocument }}</span></div>@endif
        <div class="row"><span>Pago:</span><span>{{ $sale->payment_method_label }}</span></div>
        @if($sale->payment_method === 'cash' && $sale->cash_received !== null)
            <div class="row"><span>Recibido:</span><span>S/. {{ number_format($sale->cash_received, 2) }}</span></div>
            <div class="row"><span>Vuelto:</span><span>S/. {{ number_format($sale->change_amount, 2) }}</span></div>
        @endif
        <div class="row"><span>Moneda:</span><span>PEN - Soles</span></div>

        <div class="divider">------------------------------------------</div>

        <table>
            <thead><tr><th class="qty">Cant.</th><th>Descripción</th><th class="amount">Total</th></tr></thead>
            <tbody>
                @foreach($details as $detail)
                    <tr>
                        <td class="qty">{{ $detail->quantity }}</td>
                        <td><strong>{{ $detail->product->name }}</strong> <span class="unit-price">· Unit. S/. {{ number_format($detail->price, 2) }}</span></td>
                        <td class="amount">S/. {{ number_format($detail->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <section class="summary">
            <div class="row"><span>OP. GRAVADA:</span><span>S/. {{ number_format($subtotal, 2) }}</span></div>
            <div class="row"><span>IGV (18%):</span><span>S/. {{ number_format($sale->tax, 2) }}</span></div>
            <div class="row total"><span>TOTAL:</span><span>S/. {{ number_format($sale->total, 2) }}</span></div>
        </section>

        <div class="divider">------------------------------------------</div>

        <footer>
            <div>Representación impresa de la boleta de venta electrónica</div>
            <div>Gracias por confiar en {{ $business?->name ?? config('app.name', 'DevVentas') }}</div>
            <div><strong>¡Vuelva pronto!</strong></div>
            @if($business?->website)<div>{{ $business->website }}</div>@endif
        </footer>
    </main>

    @unless(request()->boolean('embedded'))
        <div class="actions">
            <button type="button" class="close" onclick="newSale()">Nueva venta (F6)</button>
            <button type="button" class="print" onclick="printReceipt()">Imprimir (F5)</button>
        </div>
    @endunless

    <script>
        function preparePageSize() {
            const receipt = document.getElementById('receipt');
            const heightMm = Math.max(60, Math.ceil((receipt.scrollHeight / 96) * 25.4) + 3);
            let style = document.getElementById('thermal-page-size');
            if (!style) {
                style = document.createElement('style');
                style.id = 'thermal-page-size';
                document.head.appendChild(style);
            }
            style.textContent = `@media print { @page { size: 80mm ${heightMm}mm; margin: 0 !important; } html, body { width: 80mm !important; margin: 0 !important; padding: 0 !important; } }`;
        }

        function printReceipt() {
            preparePageSize();
            window.print();
        }

        function newSale() {
            if (window.parent !== window && typeof window.parent.nuevaVenta === 'function') {
                window.parent.nuevaVenta();
                return;
            }

            window.location.href = @json(route('sales.create'));
        }

        window.addEventListener('beforeprint', preparePageSize);
        window.addEventListener('keydown', function (event) {
            if (event.key === 'F5') {
                event.preventDefault();
                printReceipt();
            }
            if (event.key === 'F6') {
                event.preventDefault();
                newSale();
            }
        });
        window.focus();
    </script>
</body>
</html>
