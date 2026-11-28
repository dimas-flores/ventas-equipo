<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Terminal de Ventas') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="sale-workspace max-w-7xl mx-auto">
            <form action="{{ route('sales.store') }}" method="POST" id="formSale">
                @csrf
                <input type="hidden" name="payment_method" id="paymentMethod" value="cash">
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    
                    <div class="xl:col-span-7 space-y-6">
                        <div class="bg-white p-6 shadow-sm rounded-lg border border-gray-200">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <h3 class="sale-section-title">Cliente (opcional)</h3>
                                <span id="customerStatus" role="status" aria-live="polite" class="text-sm text-emerald-700"></span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="customerDNI" class="mb-2 block text-sm font-semibold text-slate-700">DNI / Documento</label>
                                    <input type="text" id="customerDNI" name="customer_dni" maxlength="20" placeholder="Número de documento" class="w-full border-slate-300 rounded-lg" autocomplete="off">
                                </div>
                                <div>
                                    <label for="customerName" class="mb-2 block text-sm font-semibold text-slate-700">Nombre</label>
                                    <input type="text" id="customerName" name="customer_name" maxlength="255" placeholder="Nombre del cliente" class="w-full border-slate-300 rounded-lg" autocomplete="name">
                                </div>
                            </div>
                        </div>

                        <div class="bg-white p-6 shadow-sm rounded-lg border border-gray-200">
                            <h3 class="sale-section-title mb-4"><label for="searchProducto">Buscador de Productos</label></h3>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <input type="text" id="searchProducto" placeholder="Escanea código de barras o escribe nombre..." 
                                    class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-700 bg-gray-50 text-lg" autocomplete="off" aria-describedby="productSearchHelp" autofocus>
                                
                                <div id="productResults" class="absolute left-0 right-0 bg-white border border-gray-300 rounded-lg shadow-2xl mt-1 hidden z-50 max-h-96 overflow-y-auto">
                                </div>
                            </div>
                            
                            <p id="productSearchHelp" class="mt-3 text-sm text-slate-600">Usa el lector de barras en cualquier momento para agregar directo.</p>
                        </div>
                    </div>

                    <div class="xl:col-span-5">
                        <div class="sale-summary bg-white rounded-xl border border-slate-200">
                            <div class="p-4 border-b bg-gray-50 rounded-t-lg">
                                <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                    Resumen de Venta
                                </h3>
                            </div>

                            <div id="productosContainer" class="sale-items p-4 space-y-3 bg-gray-50/50">
                                <div id="emptyProductsMessage" class="text-center py-8 text-slate-600">
                                    <svg aria-hidden="true" class="mx-auto mb-3 h-9 w-9 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12h11.2l2-8H6M9 20h.01M18 20h.01" /></svg>
                                    <p>Tu carrito está vacío</p>
                                </div>
                            </div>

                            <div class="p-6 border-t bg-white rounded-b-lg space-y-4">
                                <div class="space-y-2">
                                    <div class="flex justify-between text-gray-600">
                                        <span>Subtotal</span>
                                        <span class="font-semibold">S/. <span id="subtotalTotal">0.00</span></span>
                                    </div>
                                    <div class="flex justify-between text-gray-600">
                                        <span>IGV (18%)</span>
                                        <span class="font-semibold">S/. <span id="impuestoTotal">0.00</span></span>
                                    </div>
                                    <div class="flex justify-between sale-total text-2xl font-bold border-t pt-2">
                                        <span>TOTAL</span>
                                        <span>S/. <span id="totalSale">0.00</span></span>
                                    </div>
                                </div>

                                <div id="paymentSection" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                    <div class="mb-3 flex items-center justify-between">
                                        <span class="text-xs font-black uppercase tracking-wider text-slate-500">Método de pago</span>
                                        <span class="text-xs font-semibold text-slate-400">F2 · F3 · F4</span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2">
                                        <button type="button" data-payment-method="cash" aria-pressed="true" onclick="seleccionarMetodo('cash')"
                                            class="payment-option rounded-lg border-2 border-brand-700 bg-brand-50 px-2 py-2 text-xs font-bold text-brand-700 transition">
                                            Efectivo
                                        </button>
                                        <button type="button" data-payment-method="yape" aria-pressed="false" onclick="seleccionarMetodo('yape')"
                                            class="payment-option rounded-lg border-2 border-slate-200 bg-white px-2 py-2 text-xs font-bold text-slate-600 transition hover:border-brand-200">
                                            Yape
                                        </button>
                                        <button type="button" data-payment-method="plin" aria-pressed="false" onclick="seleccionarMetodo('plin')"
                                            class="payment-option rounded-lg border-2 border-slate-200 bg-white px-2 py-2 text-xs font-bold text-slate-600 transition hover:border-brand-200">
                                            Plin
                                        </button>
                                    </div>

                                    <div id="cashPaymentFields" class="mt-3 space-y-2">
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="font-semibold text-slate-600">Monto a cobrar</span>
                                            <strong class="text-slate-900">S/. <span id="amountToCharge">0.00</span></strong>
                                        </div>
                                        <label for="cashReceived" class="block">
                                            <span class="text-xs font-bold text-slate-500">Efectivo recibido</span>
                                            <input id="cashReceived" name="cash_received" type="number" min="0" step="0.01" inputmode="decimal"
                                                class="mt-1 block w-full text-right text-lg font-black" placeholder="0.00" aria-describedby="cashPaymentHelp" autocomplete="off">
                                        </label>
                                        <div class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2">
                                            <span class="text-xs font-bold uppercase text-emerald-700">Vuelto</span>
                                            <strong class="text-lg text-emerald-700">S/. <span id="changeAmount">0.00</span></strong>
                                        </div>
                                        <p id="cashPaymentHelp" role="status" class="hidden text-xs font-semibold text-red-600">El efectivo recibido debe cubrir el total.</p>
                                    </div>

                                    <div id="digitalPaymentHelp" class="mt-3 hidden rounded-lg bg-blue-50 px-3 py-2 text-center text-xs font-semibold text-blue-700">
                                        Confirma el pago en el teléfono antes de cobrar.
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <a href="{{ route('sales.index') }}" class="btn-secondary justify-center">
                                        Cancelar
                                    </a>
                                    <button type="button" id="btnSubmit" disabled onclick="procesarPago()"
                                        class="btn-primary justify-center w-full">
                                        COBRAR (F1)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <div id="receiptModal" class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/75 p-3 backdrop-blur-sm sm:p-5">
        <div class="flex h-[94vh] w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="font-black text-slate-900">Venta registrada</h3>
                    <p class="text-xs text-slate-500">Boleta lista para impresora térmica</p>
                </div>
                <button type="button" onclick="nuevaVenta()" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" aria-label="Cerrar">✕</button>
            </div>

            <div class="min-h-0 flex-1 overflow-auto bg-slate-100 p-3">
                <iframe id="receiptFrame" title="Boleta de venta" class="mx-auto h-full w-full rounded-lg border-0 bg-white"></iframe>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-slate-200 p-4">
                <button type="button" onclick="nuevaVenta()" class="btn-secondary justify-center">Nueva venta (F6)</button>
                <button type="button" onclick="imprimirRecibo()" class="btn-primary justify-center">Imprimir (F5)</button>
            </div>
        </div>
    </div>

    <script>
    let itemCount = 0;
    let barcodeBuffer = "";
    let lastKeyTime = Date.now();
    let typingTimer;

    const searchProducto = document.getElementById('searchProducto');
    const productResults = document.getElementById('productResults');
    const container = document.getElementById('productosContainer');
    const formSale = document.getElementById('formSale');
    const paymentMethod = document.getElementById('paymentMethod');
    const cashReceived = document.getElementById('cashReceived');
    const customerDNI = document.getElementById('customerDNI');
    const customerName = document.getElementById('customerName');
    let customerTimer;
    let saleSubmitting = false;

    // ==================== 1. ESCUCHA GLOBAL E HÍBRIDA ====================
    window.addEventListener('keydown', async function(e) {
        const receiptModal = document.getElementById('receiptModal');
        if (e.key === 'F6' && !receiptModal.classList.contains('hidden')) {
            e.preventDefault();
            nuevaVenta();
            return;
        }

        if (e.key === 'F5' && !receiptModal.classList.contains('hidden')) {
            e.preventDefault();
            imprimirRecibo();
            return;
        }

        if (e.key === 'F1') {
            e.preventDefault();
            procesarPago();
            return;
        }

        if (e.key === 'F2' || e.key === 'F3' || e.key === 'F4') {
            e.preventDefault();
            seleccionarMetodo({ F2: 'cash', F3: 'yape', F4: 'plin' }[e.key]);
            return;
        }

        if (e.key === 'Enter' && document.activeElement === cashReceived) {
            e.preventDefault();
            procesarPago();
            return;
        }

        const currentTime = Date.now();
        const diff = currentTime - lastKeyTime;
        lastKeyTime = currentTime;

        // DETECCIÓN DE LECTOR (Escritura veloz)
        if (diff < 50) { 
            if (e.key === 'Enter') {
                e.preventDefault();
                if (barcodeBuffer.length > 0) {
                    await buscarYAgregarDirecto(barcodeBuffer);
                    barcodeBuffer = "";
                }
            } else if (e.key.length === 1) {
                barcodeBuffer += e.key;
            }
        } else {
            // DETECCIÓN DE HUMANO (Escritura lenta)
            if (e.key === 'Enter' && document.activeElement === searchProducto) {
                e.preventDefault();
                const query = searchProducto.value.trim();
                if (query.length > 0) await buscarYAgregarDirecto(query);
            }
            // Reset de buffer si el ritmo es humano
            if (e.key.length === 1) barcodeBuffer = e.key;
        }
    });

    customerDNI.addEventListener('input', function() {
        clearTimeout(customerTimer);
        document.getElementById('customerStatus').textContent = '';
        const documentValue = this.value.trim();
        if (documentValue.length < 3) return;

        customerTimer = setTimeout(async () => {
            try {
                const response = await fetch(`{{ route('api.search-customers') }}?q=${encodeURIComponent(documentValue)}`);
                const customers = await response.json();
                const customer = customers.find(item => item.document_id === documentValue);
                if (customer) {
                    customerName.value = customer.name;
                    document.getElementById('customerStatus').textContent = 'Cliente encontrado';
                }
            } catch (error) {
                console.error('No se pudo consultar el cliente', error);
            }
        }, 250);
    });

    // ==================== 2. BUSCADOR VISUAL (SUGERENCIAS) ====================
    searchProducto.addEventListener('input', function() {
        clearTimeout(typingTimer);
        const query = this.value.trim();

        if (query.length >= 2) {
            typingTimer = setTimeout(async () => {
                const response = await fetch(`{{ route('api.search-products') }}?q=${encodeURIComponent(query)}`);
                const productos = await response.json();

                if (productos.length > 0) {
                    productResults.innerHTML = productos.map(p => `
                        <div class="p-4 border-b border-gray-100 cursor-pointer hover:bg-brand-50 transition-colors group"
                             onclick="gestionarAgregado(${JSON.stringify(p).replace(/"/g, '&quot;')})">
                            <div class="flex justify-between items-center">
                                <div>
                                    <span class="block font-bold text-sm group-hover:text-brand-800 text-gray-800">${p.code}</span>
                                    <span class="block text-xs group-hover:text-brand-800 text-gray-600">${p.name}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-slate-900 group-hover:text-brand-800">S/. ${p.sale_price}</span>
                                    <p class="text-xs text-slate-600 group-hover:text-brand-700">Stock: ${p.stock}</p>
                                </div>
                            </div>
                        </div>
                    `).join('');
                    productResults.classList.remove('hidden');
                } else {
                    productResults.classList.add('hidden');
                }
            }, 200); // Pequeña espera para no saturar el servidor
        } else {
            productResults.classList.add('hidden');
        }
    });

    // ==================== 3. LÓGICA DE AGREGADO DIRECTO ====================
    async function buscarYAgregarDirecto(query) {
        try {
            const response = await fetch(`{{ route('api.search-products') }}?q=${encodeURIComponent(query)}`);
            const productos = await response.json();

            if (productos.length > 0) {
                // Si escaneamos, buscamos el que coincida exacto o el primero
                const producto = productos.find(p => p.code === query) || productos[0];
                gestionarAgregado(producto);
                
                searchProducto.value = '';
                productResults.classList.add('hidden');
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }

    function gestionarAgregado(producto) {
        const filaExistente = document.querySelector(`.producto-item[data-product-id="${producto.id}"]`);
        
        if (filaExistente) {
            const inputCant = filaExistente.querySelector('.cantidad-input');
            const nuevaCant = parseInt(inputCant.value) + 1;
            if (nuevaCant <= producto.stock) {
                inputCant.value = nuevaCant;
                actualizarSubtotal(inputCant);
                filaExistente.classList.add('bg-green-100');
                setTimeout(() => filaExistente.classList.remove('bg-green-100'), 300);
            }
        } else {
            agregarProductoAlCarrito(producto.id, producto.code, producto.name, producto.sale_price, producto.stock);
        }
        searchProducto.value = '';
        productResults.classList.add('hidden');
        searchProducto.focus();
    }

    // ==================== 4. RENDERIZADO Y TOTALES ====================
    function agregarProductoAlCarrito(id, code, name, price, stock) {
        const emptyMessage = document.getElementById('emptyProductsMessage');
        if (emptyMessage) emptyMessage.remove();

        const index = itemCount++;
        const html = `
            <div class="producto-item bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-3 transition-all hover:shadow-md" 
                 data-item="${index}" data-product-id="${id}">

                <div class="flex justify-between items-start mb-2">
                    <div class="flex-grow">
                        <h4 class="text-sm font-bold text-gray-800 uppercase leading-tight">${name}</h4>
                        <span class="text-xs font-mono text-slate-600 bg-gray-100 px-1 rounded">${code}</span>
                    </div>
                    <button type="button" class="text-red-400 hover:text-red-600 transition ml-2" 
                            aria-label="Quitar producto de la venta" onclick="this.closest('.producto-item').remove(); actualizarTotales(); validarFormulario();">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <div class="flex justify-between items-center bg-gray-50 p-2 rounded-lg">
                    <div class="flex items-center gap-3">
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-slate-600 uppercase">Cantidad</span>
                            <input type="number" name="items[${index}][quantity]" aria-label="Cantidad del producto" value="1" min="1" max="${stock}"
                                class="w-16 h-8 text-sm border-gray-300 rounded-md cantidad-input focus:ring-brand-700"
                                onchange="actualizarSubtotal(this)">
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xs font-bold text-slate-600 uppercase">Precio Unit.</span>
                            <span class="text-xs font-semibold text-gray-600">S/. ${parseFloat(price).toFixed(2)}</span>
                        </div>
                    </div>

                    <div class="text-right">
                        <span class="text-xs font-bold text-slate-600 uppercase block">Subtotal</span>
                        <span class="text-base font-black text-slate-900 subtotal-display">S/. ${parseFloat(price).toFixed(2)}</span>

                        <input type="hidden" name="items[${index}][product_id]" value="${id}">
                        <input type="hidden" name="items[${index}][price]" value="${price}">
                        <input type="hidden" name="items[${index}][subtotal]" class="subtotal-value" value="${price}">
                    </div>
                </div>
            </div>`;
        
        container.insertAdjacentHTML('beforeend', html);
        actualizarTotales();
        validarFormulario();
    }

    function actualizarSubtotal(input) {
        const item = input.closest('.producto-item');
        const cant = parseFloat(item.querySelector('.cantidad-input').value) || 0;
        const prec = parseFloat(item.querySelector('input[name*="[price]"]').value) || 0;
        const sub = cant * prec;
        item.querySelector('.subtotal-display').textContent = 'S/. ' + sub.toFixed(2);
        item.querySelector('.subtotal-value').value = sub.toFixed(2);
        actualizarTotales();
    }

    function actualizarTotales() {
        let total = 0;
        document.querySelectorAll('.subtotal-value').forEach(el => total += parseFloat(el.value) || 0);
        const subtotal = total / 1.18;
        const impuesto = total - subtotal;
        document.getElementById('subtotalTotal').textContent = subtotal.toFixed(2);
        document.getElementById('impuestoTotal').textContent = impuesto.toFixed(2);
        document.getElementById('totalSale').textContent = total.toFixed(2);
        document.getElementById('amountToCharge').textContent = total.toFixed(2);
        actualizarVuelto();
        validarFormulario();
    }

    function validarFormulario() {
        const btn = document.getElementById('btnSubmit');
        const count = document.querySelectorAll('.producto-item').length;
        const total = parseFloat(document.getElementById('totalSale').textContent) || 0;
        const received = parseFloat(cashReceived.value) || 0;
        const validCash = paymentMethod.value !== 'cash' || received >= total;
        btn.disabled = count === 0 || !validCash || saleSubmitting;
    }

    function seleccionarMetodo(method) {
        paymentMethod.value = method;
        document.querySelectorAll('.payment-option').forEach(button => {
            const selected = button.dataset.paymentMethod === method;
            button.setAttribute('aria-pressed', String(selected));
            button.classList.toggle('border-brand-700', selected);
            button.classList.toggle('bg-brand-50', selected);
            button.classList.toggle('text-brand-700', selected);
            button.classList.toggle('border-slate-200', !selected);
            button.classList.toggle('bg-white', !selected);
            button.classList.toggle('text-slate-600', !selected);
        });

        document.getElementById('cashPaymentFields').classList.toggle('hidden', method !== 'cash');
        document.getElementById('digitalPaymentHelp').classList.toggle('hidden', method === 'cash');
        cashReceived.disabled = method !== 'cash';
        actualizarVuelto();
        validarFormulario();

        if (method === 'cash' && document.querySelectorAll('.producto-item').length > 0) {
            cashReceived.focus();
        }
    }

    function actualizarVuelto() {
        const total = parseFloat(document.getElementById('totalSale').textContent) || 0;
        const received = parseFloat(cashReceived.value) || 0;
        document.getElementById('changeAmount').textContent = Math.max(0, received - total).toFixed(2);

        const showInsufficient = paymentMethod.value === 'cash' && cashReceived.value !== '' && received < total;
        document.getElementById('cashPaymentHelp').classList.toggle('hidden', !showInsufficient);
        validarFormulario();
    }

    async function procesarPago() {
        if (document.querySelectorAll('.producto-item').length === 0 || saleSubmitting) return;

        const total = parseFloat(document.getElementById('totalSale').textContent) || 0;
        const received = parseFloat(cashReceived.value) || 0;
        if (paymentMethod.value === 'cash' && received < total) {
            document.getElementById('cashPaymentHelp').classList.remove('hidden');
            cashReceived.focus();
            return;
        }

        saleSubmitting = true;
        const submitButton = document.getElementById('btnSubmit');
        submitButton.disabled = true;
        submitButton.textContent = 'REGISTRANDO...';

        try {
            const response = await fetch(formSale.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(formSale),
            });
            const data = await response.json();

            if (!response.ok) {
                const errors = data.errors ? Object.values(data.errors).flat().join('\n') : data.message;
                throw new Error(errors || 'No se pudo registrar la venta.');
            }

            document.getElementById('receiptFrame').src = `${data.receipt_url}?embedded=1`;
            const receiptModal = document.getElementById('receiptModal');
            receiptModal.classList.remove('hidden');
            receiptModal.classList.add('flex');
        } catch (error) {
            alert(error.message);
            saleSubmitting = false;
            submitButton.textContent = 'COBRAR (F1)';
            validarFormulario();
        }
    }

    function imprimirRecibo() {
        const receiptWindow = document.getElementById('receiptFrame').contentWindow;
        if (typeof receiptWindow.printReceipt === 'function') {
            receiptWindow.printReceipt();
        } else {
            receiptWindow.print();
        }
    }

    function nuevaVenta() {
        window.location.href = '{{ route('sales.create') }}';
    }

    cashReceived.addEventListener('input', actualizarVuelto);
    seleccionarMetodo('cash');

    formSale.addEventListener('submit', function(event) {
        event.preventDefault();
        procesarPago();
    });
</script>

    </x-app-layout>
