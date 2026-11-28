<x-app-layout>
    @php
        $subtotal = max(0, (float) $sale->total - (float) $sale->tax);
        $businessLocation = collect([
            $business?->district,
            $business?->province,
            $business?->department,
            $business?->country,
        ])->filter()->implode(', ');
        $businessPhones = collect([$business?->phone, $business?->mobile])->filter()->implode(' / ');
    @endphp

    <style>
        .thermal-receipt {
            display: none;
            box-sizing: border-box;
            width: 80mm;
            margin: 0;
            padding: 3mm 4mm 2mm;
            color: #000;
            background: #fff;
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            line-height: 1.25;
        }

        .thermal-receipt.thermal-receipt-measure {
            display: block;
            position: fixed;
            top: 0;
            left: -1000mm;
            visibility: hidden;
        }

        .thermal-receipt .receipt-center {
            text-align: center;
        }

        .thermal-receipt .receipt-title {
            margin: 0 0 1mm;
            font-size: 16px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .thermal-receipt .receipt-subtitle {
            margin: 0;
            font-size: 12px;
            font-weight: 700;
        }

        .thermal-receipt .receipt-logo {
            display: block;
            max-width: 32mm;
            max-height: 13mm;
            margin: 0 auto 1mm;
            object-fit: contain;
            filter: grayscale(1);
        }

        .thermal-receipt .receipt-business-line {
            margin: 0.4mm 0 0;
            font-size: 9px;
            overflow-wrap: anywhere;
        }

        .thermal-receipt .receipt-document-box {
            margin: 2mm 0;
            padding: 2mm;
            border: 1px solid #000;
            text-align: center;
        }

        .thermal-receipt .receipt-document-box p {
            margin: 0;
            font-size: 11px;
            font-weight: 700;
        }

        .thermal-receipt .receipt-document-number {
            display: block;
            margin-top: 1mm;
            font-size: 15px;
            font-weight: 700;
        }

        .thermal-receipt .receipt-divider {
            margin: 1.5mm 0;
            overflow: hidden;
            white-space: nowrap;
        }

        .thermal-receipt .receipt-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 3mm;
        }

        .thermal-receipt .receipt-row > :first-child {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .thermal-receipt .receipt-row > :last-child {
            flex: 0 0 auto;
            text-align: right;
            white-space: nowrap;
        }

        .thermal-receipt .receipt-item {
            margin-bottom: 1.5mm;
            break-inside: avoid;
        }

        .thermal-receipt .receipt-products {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .thermal-receipt .receipt-products th,
        .thermal-receipt .receipt-products td {
            padding: 1mm 0.7mm;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 9px;
            vertical-align: top;
        }

        .thermal-receipt .receipt-products th {
            text-transform: uppercase;
        }

        .thermal-receipt .receipt-products .quantity-column {
            width: 12mm;
            text-align: center;
        }

        .thermal-receipt .receipt-products .total-column {
            width: 20mm;
            text-align: right;
        }

        .thermal-receipt .receipt-unit-price {
            font-size: 8px;
            font-weight: 400;
        }

        .thermal-receipt .receipt-summary {
            margin-top: 1.5mm;
            margin-left: auto;
            width: 52mm;
        }

        .thermal-receipt .receipt-item-name,
        .thermal-receipt .receipt-total {
            font-weight: 700;
        }

        .thermal-receipt .receipt-muted {
            font-size: 10px;
        }

        .thermal-receipt .receipt-total {
            margin-top: 1mm;
            font-size: 14px;
        }

        .thermal-receipt .receipt-footer {
            margin-top: 2mm;
            text-align: center;
        }

        @media print {
            @page {
                size: 80mm 200mm;
                margin: 0;
            }

            html,
            body {
                width: 80mm !important;
                min-width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            body * {
                visibility: hidden !important;
            }

            #thermal-receipt,
            #thermal-receipt * {
                visibility: visible !important;
            }

            #thermal-receipt {
                display: block !important;
                position: absolute;
                top: 0;
                left: 0;
                color: #000 !important;
                background: #fff !important;
            }
        }
    </style>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detalle de boleta {{ $sale->formatted_document_number }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 rounded-lg border border-red-300 bg-red-50 p-4 text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if($sale->status === 'cancelled')
                <div class="mb-6 rounded-xl border border-red-300 bg-red-50 p-5 text-red-800">
                    <p class="font-black uppercase tracking-wide">Venta anulada</p>
                    <p class="mt-1 text-sm">Anulada por {{ $sale->cancelledBy?->name ?? 'Usuario no disponible' }} el {{ $sale->cancelled_at?->format('d/m/Y H:i') }}.</p>
                    @if($sale->cancellation_reason)
                        <p class="mt-2 text-sm"><strong>Motivo:</strong> {{ $sale->cancellation_reason }}</p>
                    @endif
                </div>
            @elseif($sale->has_pending_cancellation)
                <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-800">
                    <p class="font-black uppercase tracking-wide">Anulación pendiente de autorización</p>
                    <p class="mt-1 text-sm">Solicitada por {{ $sale->cancellationRequestedBy?->name ?? 'Usuario no disponible' }} el {{ $sale->cancellation_requested_at?->format('d/m/Y H:i') }}.</p>
                    <p class="mt-2 text-sm"><strong>Motivo:</strong> {{ $sale->cancellation_reason }}</p>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="border-l-4 border-indigo-500 pl-4">
                            <p class="text-gray-600 text-sm uppercase">Boleta</p>
                            <p class="text-xl font-bold text-gray-900">{{ $sale->formatted_document_number }}</p>
                        </div>
                        <div class="border-l-4 border-blue-500 pl-4">
                            <p class="text-gray-600 text-sm uppercase">Fecha</p>
                            <p class="text-2xl font-bold text-gray-900">{{ $sale->sale_date->format('d/m/Y') }}</p>
                        </div>
                        <div class="border-l-4 border-green-500 pl-4">
                            <p class="text-gray-600 text-sm uppercase">Cliente</p>
                            <p class="text-lg font-semibold text-gray-900">{{ $sale->customer->name ?? 'N/A' }}</p>
                        </div>
                        <div class="border-l-4 border-purple-500 pl-4">
                            <p class="text-gray-600 text-sm uppercase">Estado</p>
                            <p class="text-lg font-semibold {{ $sale->status === 'cancelled' ? 'text-red-600' : ($sale->has_pending_cancellation ? 'text-amber-600' : 'text-green-600') }}">{{ $sale->status_label }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Detalles de Productos</h3>

                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white border border-gray-300 rounded-lg">
                            <thead class="bg-gray-100 border-b border-gray-300">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Producto</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Código</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-700 uppercase">Cantidad</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-700 uppercase">Precio Unit.</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-700 uppercase">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($details as $detail)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm text-gray-900 font-medium">{{ $detail->product->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">{{ $detail->product->code }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700 font-semibold">{{ $detail->quantity }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-700">S/. {{ number_format($detail->price, 2) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-900 font-bold">S/. {{ number_format($detail->subtotal, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                                            No hay detalles registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <p class="text-gray-600 text-sm uppercase">Subtotal</p>
                            <p class="text-3xl font-bold text-gray-900">S/. {{ number_format($subtotal, 2) }}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <p class="text-gray-600 text-sm uppercase">IGV (18%)</p>
                            <p class="text-3xl font-bold text-gray-900">S/. {{ number_format($sale->tax, 2) }}</p>
                        </div>
                        <div class="bg-indigo-50 p-4 rounded-lg border border-indigo-200">
                            <p class="text-gray-600 text-sm uppercase">Total</p>
                            <p class="text-3xl font-bold text-indigo-600">S/. {{ number_format($sale->total, 2) }}</p>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        @if($sale->status === 'completed' && ! $sale->has_pending_cancellation)
                            @can('update', $sale)
                                <a href="{{ route('sales.edit', $sale->id) }}" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                    Editar
                                </a>
                            @endcan
                        @endif
                        <button type="button" onclick="printSale()" class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                            Imprimir ticket
                        </button>
                        @if($sale->status === 'completed')
                            @can('delete', $sale)
                                <button type="button" data-reason="{{ $sale->cancellation_reason }}" onclick="cancelSale({{ $sale->id }}, this.dataset.reason, {{ $sale->has_pending_cancellation ? 'true' : 'false' }})" class="px-6 py-2 {{ $sale->has_pending_cancellation ? 'bg-amber-600 hover:bg-amber-700' : 'bg-red-600 hover:bg-red-700' }} text-white rounded-lg transition-colors">
                                    {{ $sale->has_pending_cancellation ? 'Autorizar anulación' : (auth()->user()->isAdministrator() ? 'Anular venta' : 'Solicitar anulación') }}
                                </button>
                            @endcan
                        @endif
                        <a href="{{ route('sales.index') }}" class="px-6 py-2 bg-gray-400 text-white rounded-lg hover:bg-gray-500 transition-colors">
                            Volver
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section id="thermal-receipt" class="thermal-receipt" aria-label="Boleta de venta electrónica">
        <header class="receipt-center">
            @if($business?->logo)
                <img src="{{ route('business.logo') }}?v={{ $business->updated_at?->timestamp }}" alt="Logo" class="receipt-logo">
            @endif
            <h1 class="receipt-title">{{ $business?->name ?? config('app.name', 'DevVentas') }}</h1>
            @if($business?->business_activity)
                <p class="receipt-business-line">{{ $business->business_activity }}</p>
            @endif
            @if($businessLocation)
                <p class="receipt-business-line">{{ $businessLocation }}</p>
            @endif
            @if($business?->address)
                <p class="receipt-business-line">{{ $business->address }}</p>
            @endif
            @if($business?->nit_ruc)
                <p class="receipt-business-line">RUC: {{ $business->nit_ruc }}</p>
            @endif
            @if($businessPhones)
                <p class="receipt-business-line">Tel: {{ $businessPhones }}</p>
            @endif
        </header>

        <div class="receipt-document-box">
            <p>BOLETA DE VENTA ELECTRÓNICA</p>
            <span class="receipt-document-number">{{ $sale->formatted_document_number }}</span>
            @if($sale->status === 'cancelled')
                <p>*** DOCUMENTO ANULADO ***</p>
            @endif
        </div>

        <div class="receipt-row">
            <span>Fecha de emisión:</span>
            <span>{{ $sale->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="receipt-row">
            <span>Cliente:</span>
            <span>{{ $sale->customer?->name ?? 'Cliente general' }}</span>
        </div>
        <div class="receipt-row">
            <span>DNI / Documento:</span>
            <span>{{ $sale->customer?->document_id ?? 'N/D' }}</span>
        </div>
        <div class="receipt-row">
            <span>Moneda:</span>
            <span>{{ ($sale->currency ?? 'PEN') === 'PEN' ? 'PEN - Soles' : $sale->currency }}</span>
        </div>
        <div class="receipt-row">
            <span>Medio de pago:</span>
            <span>{{ $sale->payment_method_label }}</span>
        </div>
        @if($sale->payment_method === 'cash' && $sale->cash_received !== null)
            <div class="receipt-row">
                <span>Efectivo recibido:</span>
                <span>S/. {{ number_format($sale->cash_received, 2) }}</span>
            </div>
            <div class="receipt-row">
                <span>Vuelto:</span>
                <span>S/. {{ number_format($sale->change_amount, 2) }}</span>
            </div>
        @endif

        <div class="receipt-divider">------------------------------------------</div>

        <table class="receipt-products">
            <thead>
                <tr>
                    <th class="quantity-column">Cant.</th>
                    <th>Descripción</th>
                    <th class="total-column">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($details as $detail)
                    <tr>
                        <td class="quantity-column">{{ $detail->quantity }}</td>
                        <td><strong>{{ $detail->product->name }}</strong> <span class="receipt-unit-price">· Unit. S/. {{ number_format($detail->price, 2) }}</span></td>
                        <td class="total-column">S/. {{ number_format($detail->subtotal, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="receipt-center">Sin productos</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="receipt-summary">
            <div class="receipt-row">
                <span>OP. GRAVADA:</span>
                <span>S/. {{ number_format($subtotal, 2) }}</span>
            </div>
            <div class="receipt-row">
                <span>IGV (18%):</span>
                <span>S/. {{ number_format($sale->tax, 2) }}</span>
            </div>
            <div class="receipt-row receipt-total">
                <span>TOTAL:</span>
                <span>S/. {{ number_format($sale->total, 2) }}</span>
            </div>
        </div>

        <div class="receipt-divider">------------------------------------------</div>

        <footer class="receipt-footer">
            <div>Representación impresa de la boleta de venta electrónica</div>
            <div class="receipt-business-line">Gracias por confiar en {{ $business?->name ?? config('app.name', 'DevVentas') }}</div>
            <div class="receipt-business-line"><strong>¡Vuelva pronto!</strong></div>
            @if($business?->website)
                <div class="receipt-business-line">{{ $business->website }}</div>
            @endif
        </footer>
    </section>

    <div id="receiptPrintModal" class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/75 p-3 backdrop-blur-sm sm:p-5">
        <div class="flex h-[94vh] w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="font-black text-slate-900">Boleta de venta</h3>
                    <p class="text-xs text-slate-500">Vista para impresora térmica</p>
                </div>
                <button type="button" onclick="closeReceiptModal()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" aria-label="Cerrar">✕</button>
            </div>
            <div class="min-h-0 flex-1 overflow-auto bg-slate-100 p-3">
                <iframe id="receiptPrintFrame" title="Boleta de venta" class="mx-auto h-full w-full rounded-lg border-0 bg-white"></iframe>
            </div>
            <div class="grid grid-cols-2 gap-3 border-t border-slate-200 p-4">
                <button type="button" onclick="closeReceiptModal()" class="btn-secondary justify-center">Cerrar</button>
                <button type="button" onclick="printReceiptFrame()" class="btn-primary justify-center">Imprimir (F5)</button>
            </div>
        </div>
    </div>

    <script>
        function prepareThermalPageSize() {
            const receipt = document.getElementById('thermal-receipt');
            const measurement = receipt.cloneNode(true);
            measurement.removeAttribute('id');
            measurement.setAttribute('aria-hidden', 'true');
            measurement.classList.add('thermal-receipt-measure');
            document.body.appendChild(measurement);

            const millimetersPerPixel = 25.4 / 96;
            const contentHeight = measurement.getBoundingClientRect().height;
            const pageHeight = Math.max(30, Math.ceil(contentHeight * millimetersPerPixel) + 1);
            measurement.remove();

            let pageStyle = document.getElementById('thermal-page-size');

            if (!pageStyle) {
                pageStyle = document.createElement('style');
                pageStyle.id = 'thermal-page-size';
                document.body.appendChild(pageStyle);
            }

            pageStyle.textContent = `@media print { @page { size: 80mm ${pageHeight}mm; margin: 0; } }`;
        }

        function printSale() {
            document.getElementById('receiptPrintFrame').src = '{{ route('sales.print', $sale) }}?embedded=1';
            const modal = document.getElementById('receiptPrintModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeReceiptModal() {
            const modal = document.getElementById('receiptPrintModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function printReceiptFrame() {
            const receiptWindow = document.getElementById('receiptPrintFrame').contentWindow;
            if (typeof receiptWindow.printReceipt === 'function') {
                receiptWindow.printReceipt();
            } else {
                receiptWindow.print();
            }
        }

        window.addEventListener('keydown', function (event) {
            const modal = document.getElementById('receiptPrintModal');
            if (event.key === 'F5' && !modal.classList.contains('hidden')) {
                event.preventDefault();
                printReceiptFrame();
            }
        });

        window.addEventListener('beforeprint', prepareThermalPageSize);

        function cancelSale(saleId, currentReason = '', authorize = false) {
            const reason = prompt(authorize ? 'Motivo registrado para la anulación:' : 'Motivo de la anulación:', currentReason || '');
            if (reason === null) return;
            if (! reason.trim()) {
                alert('Debes indicar el motivo de la anulación.');
                return;
            }
            const message = authorize
                ? '¿Autorizar esta anulación? Se restaurará el stock y se descontará la venta de caja.'
                : @json(auth()->user()->isAdministrator()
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
