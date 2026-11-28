<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Ingreso de compra al inventario') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('error'))
                <div class="mb-4 rounded-lg border border-red-400 bg-red-100 p-4 text-red-700">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-lg border border-red-400 bg-red-100 p-4 text-red-700">
                    <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div id="draftNotice" class="mb-4 hidden items-center justify-between gap-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <p id="draftNoticeText">Borrador guardado en este navegador.</p>
                <button type="button" id="btnDiscardDraft" class="shrink-0 font-bold text-amber-900 underline decoration-amber-400 underline-offset-2 hover:text-amber-700">
                    Descartar borrador
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="bg-white p-6 shadow-sm sm:rounded-lg border border-gray-200 h-fit">
                    <h3 class="text-lg font-bold mb-4 text-gray-700 border-b pb-2">Producto comprado</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Código de barras o SKU</label>
                            <input type="hidden" id="temp_product_id">
                            <input type="text" id="temp_code" maxlength="20" class="w-full border-gray-300 rounded-md shadow-sm" placeholder="Déjalo vacío para generarlo">
                            <p id="productLookupStatus" class="mt-1 text-xs text-gray-500">Escanea un código existente para completar sus datos. Si está vacío, se generará uno nuevo.</p>
                            <div id="productMatches" class="mt-2 hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg"></div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nombre</label>
                            <input type="text" id="temp_name" class="w-full border-gray-300 rounded-md shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Descripción (Opcional)</label>
                            <textarea id="temp_description" rows="2" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500"></textarea>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">P. Compra</label>
                                <input type="number" id="temp_price" step="0.01" min="0.01" class="w-full border-gray-300 rounded-md shadow-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">P. Venta final</label>
                                <input type="number" id="temp_sale_price" step="0.01" min="0.01" class="w-full border-gray-300 rounded-md shadow-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Cantidad comprada</label>
                                <input type="number" id="temp_stock" min="1" class="w-full border-gray-300 rounded-md shadow-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Número de lote (opcional)</label>
                                <input type="text" id="temp_batch" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500" placeholder="Ej: L102">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Fecha de vencimiento (opcional)</label>
                                <input type="date" id="temp_expiry" min="{{ now()->addDay()->toDateString() }}" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">Si indicas una fecha, debe ser posterior a hoy.</p>
                            </div>
                        </div>
                        <button type="button" id="btnAddToList" class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 font-bold transition">
                            + Agregar a la Lista
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-2 bg-white p-6 shadow-sm sm:rounded-lg border border-gray-200">
                    <form id="productIntakeForm" action="{{ route('products.store') }}" method="POST">
                        @csrf
                        <h3 class="text-lg font-bold mb-4 text-gray-700 border-b pb-2">Detalle de la compra</h3>
                        <div class="mb-5 rounded-lg border border-indigo-100 bg-indigo-50 p-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nota de compra (opcional)</label>
                                <input type="text" id="purchase_notes" name="purchase_notes" maxlength="500" value="{{ old('purchase_notes') }}" placeholder="Proveedor, comprobante o detalle" class="mt-1 w-full rounded-md border-gray-300 shadow-sm">
                                <p class="mt-1 text-xs text-indigo-700">La compra actualizará el inventario y la inversión registrada. No afectará la caja ni los gastos de la tienda.</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto min-h-[300px]">
                            <table class="min-w-full divide-y divide-gray-200" id="productsTable">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Código</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Producto</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Descripción</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">P. compra</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">P. venta</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Stock</th>
                                        <th class="px-4 py-2"></th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200" id="tableBody">
                                    </tbody>
                            </table>
                        </div>
                        <div class="mt-6 grid grid-cols-3 gap-3 rounded-lg bg-gray-50 p-4 text-center">
                            <div><p class="text-xs uppercase text-gray-500">Productos</p><p id="summaryProducts" class="text-xl font-bold text-gray-900">0</p></div>
                            <div><p class="text-xs uppercase text-gray-500">Unidades</p><p id="summaryUnits" class="text-xl font-bold text-gray-900">0</p></div>
                            <div><p class="text-xs uppercase text-gray-500">Costo total</p><p class="text-xl font-bold text-indigo-700">S/. <span id="summaryCost">0.00</span></p></div>
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button type="submit" id="btnSaveAll" class="hidden bg-green-600 text-white px-8 py-3 rounded-lg hover:bg-green-700 font-bold shadow-lg transition">
                                Registrar compra e inventario
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <script>
    const btnAdd = document.getElementById('btnAddToList');
    const tableBody = document.getElementById('tableBody');
    const btnSaveAll = document.getElementById('btnSaveAll');
    const inputCode = document.getElementById('temp_code');
    const inputProductId = document.getElementById('temp_product_id');
    const productMatches = document.getElementById('productMatches');
    const productLookupStatus = document.getElementById('productLookupStatus');
    const purchaseNotes = document.getElementById('purchase_notes');
    const draftNotice = document.getElementById('draftNotice');
    const draftNoticeText = document.getElementById('draftNoticeText');
    const minimumExpiryDate = @js(now()->addDay()->toDateString());
    const draftKey = 'sisventas:product-intake-draft:v1:user-{{ auth()->id() }}';
    const draftInputIds = ['temp_product_id', 'temp_code', 'temp_name', 'temp_description', 'temp_price', 'temp_sale_price', 'temp_stock', 'temp_batch', 'temp_expiry'];
    let lookupTimer;
    let lookupResults = [];
    let itemIndex = 0;
    let draftSaveTimer;

    inputCode.addEventListener('input', function() {
        inputProductId.value = '';
        clearTimeout(lookupTimer);
        const query = this.value.trim();
        productLookupStatus.textContent = 'Escanea un código existente para completar sus datos. Si está vacío, se generará uno nuevo.';
        if (query.length < 2) {
            hideProductMatches();
            return;
        }
        lookupTimer = setTimeout(() => searchExistingProducts(query), 220);
    });

    inputCode.addEventListener('keydown', async function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(lookupTimer);
            const query = this.value.trim();
            if (query.length >= 2) {
                await searchExistingProducts(query);
                const exactMatch = lookupResults.find(product => product.code.toUpperCase() === query.toUpperCase());
                if (exactMatch) {
                    selectExistingProduct(exactMatch);
                    document.getElementById('temp_stock').focus();
                    return;
                }
            }
            document.getElementById('temp_name').focus();
        }
    });

    productMatches.addEventListener('click', function(event) {
        const button = event.target.closest('[data-product-index]');
        if (!button) return;
        selectExistingProduct(lookupResults[Number(button.dataset.productIndex)]);
    });

    async function searchExistingProducts(query) {
        try {
            const response = await fetch(`{{ route('api.products.intake-search') }}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
            });
            if (window.handleExpiredSession && await window.handleExpiredSession(response)) return;
            if (!response.ok) throw new Error('No se pudo buscar el producto.');
            lookupResults = await response.json();
            renderProductMatches();
        } catch (error) {
            hideProductMatches();
            productLookupStatus.textContent = error.message;
        }
    }

    function renderProductMatches() {
        if (lookupResults.length === 0) {
            hideProductMatches();
            productLookupStatus.textContent = 'Producto nuevo: completa sus datos para registrarlo.';
            return;
        }

        productMatches.innerHTML = lookupResults.map((product, index) => `
            <button type="button" data-product-index="${index}" class="flex w-full items-center justify-between gap-3 border-b border-slate-100 px-3 py-2 text-left last:border-0 hover:bg-indigo-50">
                <span><strong class="block text-sm text-slate-800">${escapeHtml(product.name)}</strong><span class="text-xs text-slate-500">${escapeHtml(product.code)}</span></span>
                <span class="text-xs font-semibold text-slate-500">Stock ${product.stock}</span>
            </button>
        `).join('');
        productMatches.classList.remove('hidden');
    }

    function hideProductMatches() {
        lookupResults = [];
        productMatches.innerHTML = '';
        productMatches.classList.add('hidden');
    }

    function selectExistingProduct(product) {
        if (!product) return;
        inputProductId.value = product.id;
        inputCode.value = product.code;
        document.getElementById('temp_name').value = product.name;
        document.getElementById('temp_description').value = product.description || '';
        document.getElementById('temp_price').value = Number(product.purchase_price).toFixed(2);
        document.getElementById('temp_sale_price').value = Number(product.sale_price).toFixed(2);
        productLookupStatus.textContent = `Producto existente · Stock actual: ${product.stock}. La compra se sumará al inventario.`;
        hideProductMatches();
        scheduleDraftSave();
    }

    btnAdd.addEventListener('click', function() {
        const code = inputCode.value;
        const name = document.getElementById('temp_name').value;
        const description = document.getElementById('temp_description').value;
        const batch = document.getElementById('temp_batch').value;
        const expiry = document.getElementById('temp_expiry').value;
        const price = document.getElementById('temp_price').value;
        const salePrice = document.getElementById('temp_sale_price').value;
        const stock = document.getElementById('temp_stock').value;

        const productId = inputProductId.value;

        if(!name || !price || !salePrice || !stock) {
            alert('Completa nombre, precio de compra, precio final de venta y cantidad. El código, lote y vencimiento pueden quedar vacíos.');
            return;
        }

        if (expiry && expiry < minimumExpiryDate) {
            alert('La fecha de vencimiento debe ser posterior a hoy. También puedes dejarla vacía si el producto no vence.');
            document.getElementById('temp_expiry').focus();
            return;
        }

        const duplicatedProduct = productId && [...tableBody.querySelectorAll('input[name*="[product_id]"]')]
            .some(input => input.value === productId);
        const normalizedCode = code.trim().toUpperCase();
        const duplicatedCode = normalizedCode && [...tableBody.querySelectorAll('input[name*="[code]"]')]
            .some(input => input.value === normalizedCode);
        if (duplicatedProduct || duplicatedCode) {
            alert('Este producto ya está en el detalle de la compra. Elimínalo de la lista para cambiar la cantidad.');
            return;
        }

        appendProductRow({
            product_id: productId,
            code: normalizedCode,
            name,
            description,
            batch_number: batch,
            expiry_date: expiry,
            purchase_price: price,
            sale_price: salePrice,
            stock,
        });
        clearInputs();
        checkTable();
    });

    function appendProductRow(product) {
        const safeProductId = escapeHtml(product.product_id);
        const safeCode = escapeHtml(product.code);
        const safeName = escapeHtml(product.name);
        const safeDescription = escapeHtml(product.description);
        const safeBatch = escapeHtml(product.batch_number);
        const safeExpiry = escapeHtml(product.expiry_date);
        const safePrice = escapeHtml(product.purchase_price);
        const safeSalePrice = escapeHtml(product.sale_price);
        const safeStock = escapeHtml(product.stock);
        const row = document.createElement('tr');

        row.innerHTML = `
            <td class="px-4 py-2 text-sm font-bold text-indigo-700">${safeCode || 'Automático'}
                <input type="hidden" name="products[${itemIndex}][product_id]" value="${safeProductId}">
                <input type="hidden" name="products[${itemIndex}][code]" value="${safeCode}">
            </td>
            <td class="px-4 py-2 text-sm">${safeName}
                <input type="hidden" name="products[${itemIndex}][name]" value="${safeName}">
            </td>
            <td class="px-4 py-3">
                <div class="mb-2">
                    <p class="text-sm text-gray-800 font-medium line-clamp-1" title="${safeDescription}">
                        ${safeDescription || '<span class="text-gray-400 italic">Sin descripción</span>'}
                    </p>
                    <input type="hidden" name="products[${itemIndex}][description]" value="${safeDescription}">
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200 uppercase">
                        Lote: ${safeBatch || 'Sin lote'}
                    </span>
                    <input type="hidden" name="products[${itemIndex}][batch_number]" value="${safeBatch}">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-gray-50 text-gray-600 border border-gray-200">
                        ${safeExpiry ? `Vence: ${safeExpiry}` : 'Sin vencimiento'}
                    </span>
                    <input type="hidden" name="products[${itemIndex}][expiry_date]" value="${safeExpiry}">
                </div>
            </td>
            <td class="px-4 py-2 text-sm">S/. ${safePrice}
                <input type="hidden" name="products[${itemIndex}][purchase_price]" value="${safePrice}">
            </td>
            <td class="px-4 py-2 text-sm font-semibold text-emerald-700">S/. ${safeSalePrice}
                <input type="hidden" name="products[${itemIndex}][sale_price]" value="${safeSalePrice}">
            </td>
            <td class="px-4 py-2 text-sm font-bold">${safeStock}
                <input type="hidden" name="products[${itemIndex}][stock]" value="${safeStock}">
            </td>
            <td class="px-4 py-2 text-right">
                <button type="button" data-remove-product class="text-red-600 font-bold" aria-label="Quitar producto">×</button>
            </td>
        `;
        tableBody.appendChild(row);
        itemIndex++;
    }

    function clearInputs() {
        inputProductId.value = '';
        inputCode.value = '';
        document.getElementById('temp_name').value = '';
        document.getElementById('temp_description').value = ''; // Limpia descripción
        document.getElementById('temp_price').value = '';
        document.getElementById('temp_sale_price').value = '';
        document.getElementById('temp_stock').value = '';
        document.getElementById('temp_batch').value = '';
        document.getElementById('temp_expiry').value = '';
        productLookupStatus.textContent = 'Escanea un código existente para completar sus datos. Si está vacío, se generará uno nuevo.';
        hideProductMatches();
        inputCode.focus();
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>'"]/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;',
        })[character]);
    }

    function rowValue(row, field) {
        return row.querySelector(`[name$="[${field}]"]`)?.value || '';
    }

    function validateProductExpiries(showAlert = true) {
        const rows = [...tableBody.querySelectorAll('tr')];
        rows.forEach(row => row.classList.remove('bg-red-50', 'ring-1', 'ring-inset', 'ring-red-300'));

        const invalidIndex = rows.findIndex(row => {
            const expiry = rowValue(row, 'expiry_date');
            return expiry && expiry < minimumExpiryDate;
        });

        if (invalidIndex === -1) return true;

        const invalidRow = rows[invalidIndex];
        const productName = rowValue(invalidRow, 'name') || `Producto n.º ${invalidIndex + 1}`;
        invalidRow.classList.add('bg-red-50', 'ring-1', 'ring-inset', 'ring-red-300');
        invalidRow.scrollIntoView({ behavior: 'smooth', block: 'center' });

        if (showAlert) {
            alert(`El producto n.º ${invalidIndex + 1} (${productName}) tiene una fecha de vencimiento que no es posterior a hoy. Corrígelo o quita el producto y agrégalo sin fecha.`);
        }

        return false;
    }

    function collectDraftProducts() {
        return [...tableBody.querySelectorAll('tr')].map(row => ({
            product_id: rowValue(row, 'product_id'),
            code: rowValue(row, 'code'),
            name: rowValue(row, 'name'),
            description: rowValue(row, 'description'),
            batch_number: rowValue(row, 'batch_number'),
            expiry_date: rowValue(row, 'expiry_date'),
            purchase_price: rowValue(row, 'purchase_price'),
            sale_price: rowValue(row, 'sale_price'),
            stock: rowValue(row, 'stock'),
        }));
    }

    function collectEditorValues() {
        return Object.fromEntries(draftInputIds.map(id => [id, document.getElementById(id)?.value || '']));
    }

    function scheduleDraftSave() {
        clearTimeout(draftSaveTimer);
        draftSaveTimer = setTimeout(saveDraft, 250);
    }

    function saveDraft() {
        const products = collectDraftProducts();
        const editor = collectEditorValues();
        const notes = purchaseNotes.value;
        const hasEditorData = Object.values(editor).some(value => String(value).trim() !== '');

        if (products.length === 0 && !hasEditorData && notes.trim() === '') {
            localStorage.removeItem(draftKey);
            draftNotice.classList.add('hidden');
            draftNotice.classList.remove('flex');
            return;
        }

        try {
            localStorage.setItem(draftKey, JSON.stringify({
                version: 1,
                saved_at: new Date().toISOString(),
                products,
                editor,
                purchase_notes: notes,
            }));
            draftNoticeText.textContent = `Borrador guardado automáticamente · ${products.length} producto(s).`;
            draftNotice.classList.remove('hidden');
            draftNotice.classList.add('flex');
        } catch {
            draftNoticeText.textContent = 'El navegador no permitió guardar el borrador. Mantén esta página abierta.';
            draftNotice.classList.remove('hidden');
            draftNotice.classList.add('flex');
        }
    }

    function restoreDraft() {
        const rawDraft = localStorage.getItem(draftKey);
        if (!rawDraft) return;

        try {
            const draft = JSON.parse(rawDraft);
            if (draft.version !== 1 || !Array.isArray(draft.products)) return;

            draft.products.forEach(product => appendProductRow(product));
            Object.entries(draft.editor || {}).forEach(([id, value]) => {
                if (draftInputIds.includes(id) && document.getElementById(id)) {
                    document.getElementById(id).value = value ?? '';
                }
            });
            purchaseNotes.value = draft.purchase_notes || purchaseNotes.value;

            const savedAt = draft.saved_at ? new Date(draft.saved_at).toLocaleString('es-PE') : '';
            draftNoticeText.textContent = `Borrador restaurado: ${draft.products.length} producto(s)${savedAt ? ` · guardado ${savedAt}` : ''}.`;
            draftNotice.classList.remove('hidden');
            draftNotice.classList.add('flex');
        } catch {
            localStorage.removeItem(draftKey);
        }
    }

    function checkTable(shouldSave = true) {
        btnSaveAll.classList.toggle('hidden', tableBody.children.length === 0);
        const rows = [...tableBody.querySelectorAll('tr')];
        const units = rows.reduce((total, row) => total + Number(row.querySelector('input[name*="[stock]"]').value || 0), 0);
        const cost = rows.reduce((total, row) => {
            const quantity = Number(row.querySelector('input[name*="[stock]"]').value || 0);
            const price = Number(row.querySelector('input[name*="[purchase_price]"]').value || 0);
            return total + (quantity * price);
        }, 0);
        document.getElementById('summaryProducts').textContent = rows.length;
        document.getElementById('summaryUnits').textContent = units;
        document.getElementById('summaryCost').textContent = cost.toFixed(2);
        if (shouldSave) saveDraft();
    }

    tableBody.addEventListener('click', function(event) {
        const removeButton = event.target.closest('[data-remove-product]');
        if (!removeButton) return;
        removeButton.closest('tr').remove();
        checkTable();
    });

    [...draftInputIds.map(id => document.getElementById(id)), purchaseNotes]
        .filter(Boolean)
        .forEach(input => input.addEventListener('input', scheduleDraftSave));

    document.getElementById('btnDiscardDraft').addEventListener('click', function() {
        localStorage.removeItem(draftKey);
        tableBody.innerHTML = '';
        purchaseNotes.value = '';
        clearInputs();
        checkTable(false);
        draftNotice.classList.add('hidden');
        draftNotice.classList.remove('flex');
    });

    document.getElementById('productIntakeForm').addEventListener('submit', function(event) {
        if (!validateProductExpiries()) {
            event.preventDefault();
            return;
        }

        saveDraft();
    });
    window.addEventListener('beforeunload', saveDraft);

    restoreDraft();
    checkTable(false);
    </script>
</x-app-layout>
