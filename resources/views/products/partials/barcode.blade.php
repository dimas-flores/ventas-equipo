<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Código de barras: {{ $product->name }}
        </h2>
    </x-slot>

    <style>
        .barcode-label {
            box-sizing: border-box;
            width: 80mm;
            height: 32mm;
            overflow: hidden;
            padding: 2mm 4mm;
            color: #000;
            background: #fff;
            text-align: center;
            font-family: Arial, sans-serif;
        }

        .barcode-label-name {
            overflow: hidden;
            margin: 0;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.15;
            text-overflow: ellipsis;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .barcode-label svg {
            display: block;
            max-width: 72mm;
            height: 20mm;
            margin: 0 auto;
        }

        .barcode-label-price {
            margin: -1mm 0 0;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
        }

        @media print {
            @page {
                size: 80mm 32mm;
                margin: 0;
            }

            html,
            body {
                width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            body * {
                visibility: hidden !important;
            }

            #barcode-labels,
            #barcode-labels * {
                visibility: visible !important;
            }

            #barcode-labels {
                position: absolute;
                top: 0;
                left: 0;
                width: 80mm;
                margin: 0;
                padding: 0;
            }

            .barcode-label {
                break-after: page;
                page-break-after: always;
            }

            .barcode-label:last-child {
                break-after: auto;
                page-break-after: auto;
            }
        }
    </style>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900">Etiqueta térmica Code 128</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        El código impreso y el registrado en el producto son el mismo: <strong>{{ $product->code }}</strong>.
                    </p>
                </div>

                <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end">
                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">Cantidad de etiquetas</span>
                        <input id="labelCopies" type="number" min="1" max="100" value="1"
                            class="mt-1 w-32 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </label>
                    <button type="button" onclick="printBarcodeLabels()"
                        class="rounded-lg bg-emerald-600 px-5 py-2 text-white hover:bg-emerald-700">
                        Imprimir etiquetas
                    </button>
                    <a href="{{ route('products.index') }}"
                        class="rounded-lg bg-gray-200 px-5 py-2 text-center text-gray-700 hover:bg-gray-300">
                        Volver
                    </a>
                </div>

                <div class="overflow-x-auto rounded-lg border border-dashed border-gray-300 bg-gray-100 p-4">
                    <div id="barcode-labels" class="mx-auto w-fit bg-white shadow-sm"></div>
                </div>
            </div>
        </div>
    </div>

    <template id="barcode-label-template">
        <article class="barcode-label">
            <p class="barcode-label-name">{{ $product->name }}</p>
            <svg class="barcode-svg" data-barcode-value="{{ $product->code }}"></svg>
            <p class="barcode-label-price">S/. {{ number_format($product->sale_price, 2) }}</p>
        </article>
    </template>

    <script>
        function renderBarcodeLabels(copies = 1) {
            const container = document.getElementById('barcode-labels');
            const template = document.getElementById('barcode-label-template');
            container.replaceChildren();

            for (let index = 0; index < copies; index++) {
                container.appendChild(template.content.cloneNode(true));
            }

            container.querySelectorAll('.barcode-svg').forEach((barcode) => {
                window.JsBarcode(barcode, barcode.dataset.barcodeValue, {
                    format: 'CODE128',
                    width: 1.6,
                    height: 54,
                    margin: 0,
                    displayValue: true,
                    fontSize: 13,
                    textMargin: 1,
                });
            });
        }

        function printBarcodeLabels() {
            const input = document.getElementById('labelCopies');
            const copies = Math.min(100, Math.max(1, Number.parseInt(input.value, 10) || 1));
            input.value = copies;
            renderBarcodeLabels(copies);
            window.setTimeout(() => window.print(), 50);
        }

        document.addEventListener('DOMContentLoaded', () => renderBarcodeLabels());
    </script>
</x-app-layout>
