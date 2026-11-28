<?php

namespace App\Http\Controllers;

use App\Models\CashBox;
use App\Models\CashBoxMovement;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalesController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $user = Auth::user();

        $query = Sale::query();

        if (! $user->isAdministrator()) {
            $query->where('user_id', $user->id);
        }

        if (filled($data['from'] ?? null)) {
            $query->whereDate('created_at', '>=', $data['from']);
        }

        if (filled($data['to'] ?? null)) {
            $query->whereDate('created_at', '<=', $data['to']);
        }

        $sales = $query->with(['customer', 'user'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'from' => $data['from'] ?? '',
            'to' => $data['to'] ?? '',
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $products = Product::where('stock', '>', 0)->get();
        if (! auth()->user()->hasOpenBox()) {
            return redirect()->route('dashboard')
                ->with('error', 'La caja de la sucursal está cerrada. Un administrador debe abrirla antes de vender.');
        }

        return view('sales.partials.create', compact('products'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_dni' => 'nullable|string|max:20',
            'customer_name' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,yape,plin',
            'cash_received' => 'required_if:payment_method,cash|nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0.01',
        ]);

        try {
            $sale = DB::transaction(function () use ($data) {
                $user = Auth::user();
                $openCashBox = CashBox::currentOpenQuery()
                    ->latest('opening_date')
                    ->lockForUpdate()
                    ->first();

                if (! $openCashBox) {
                    throw new \RuntimeException('La caja de la sucursal está cerrada. Un administrador debe abrirla antes de vender.');
                }

                $customer = $this->resolveCustomer(
                    $data['customer_dni'] ?? null,
                    $data['customer_name'] ?? null,
                );

                $documentSeries = CompanyProfile::query()->value('receipt_series') ?: 'B001';

                $sale = Sale::create([
                    'user_id' => $user->id,
                    'customer_id' => $customer->id,
                    'document_series' => $documentSeries,
                    'sale_date' => Carbon::now()->toDateString(),
                    'total' => 0,
                    'tax' => 0,
                    'currency' => 'PEN',
                    'payment_method' => $data['payment_method'],
                    'status' => 'completed',
                ]);
                $sale->update(['document_number' => $sale->id]);

                $productIds = collect($data['items'])->pluck('product_id')->unique()->sort()->values();
                $products = Product::whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                $total = 0;

                foreach ($data['items'] as $item) {
                    $product = $products->get((int) $item['product_id']);

                    if (! $product || $product->stock < $item['quantity']) {
                        $name = $product?->name ?? 'seleccionado';
                        throw new \RuntimeException("Stock insuficiente para {$name}.");
                    }

                    $subtotal = round($item['quantity'] * $item['price'], 2);
                    $total += $subtotal;

                    $sale->details()->create([
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'cost_price' => $product->purchase_price,
                        'subtotal' => $subtotal,
                    ]);

                    $product->stock -= $item['quantity'];
                    $product->save();
                }

                $total = round($total, 2);
                $cashReceived = null;
                $changeAmount = 0;

                if ($data['payment_method'] === 'cash') {
                    $cashReceived = round((float) $data['cash_received'], 2);

                    if ($cashReceived < $total) {
                        throw new \RuntimeException('El efectivo recibido no cubre el total de la venta.');
                    }

                    $changeAmount = round($cashReceived - $total, 2);
                }

                $sale->update([
                    'total' => $total,
                    'tax' => $this->includedTax($total),
                    'cash_received' => $cashReceived,
                    'change_amount' => $changeAmount,
                ]);

                CashBoxMovement::create([
                    'cash_box_id' => $openCashBox->id,
                    'user_id' => $user->id,
                    'type' => 'entry',
                    'amount' => $total,
                    'concept' => 'Venta',
                    'description' => "Venta #{$sale->id} - {$sale->payment_method_label}",
                    'sale_id' => $sale->id,
                ]);

                $openCashBox->increment('total_entries', $total);

                return $sale;
            });

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Venta #{$sale->id} registrada exitosamente.",
                    'receipt_url' => route('sales.print', $sale),
                ], 201);
            }

            return redirect()->route('sales.print', $sale->id)
                ->with('success', "Venta #{$sale->id} registrada exitosamente por S/. {$sale->total}");

        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->route('sales.create')
                ->with('error', 'Error al registrar venta: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Sale $sale)
    {
        $this->authorize('view', $sale);

        $sale->loadMissing(['customer', 'user', 'cancelledBy', 'cancellationRequestedBy']);
        $details = $sale->details()->with('product')->get();
        $business = CompanyProfile::query()->first();

        return view('sales.partials.show', compact('sale', 'details', 'business'));
    }

    public function printReceipt(Sale $sale)
    {
        $this->authorize('view', $sale);

        $sale->loadMissing(['customer', 'user', 'cancelledBy', 'cancellationRequestedBy']);
        $details = $sale->details()->with('product')->get();
        $business = CompanyProfile::query()->first();

        return view('sales.print', compact('sale', 'details', 'business'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Sale $sale)
    {
        $this->authorize('update', $sale);

        if ($sale->status !== 'completed' || $sale->has_pending_cancellation) {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'Una venta anulada o con anulación pendiente no puede editarse.');
        }

        $products = Product::all();
        $customers = Customer::all();
        $details = $sale->details()->with('product')->get();

        return view('sales.partials.edit', compact('sale', 'products', 'customers', 'details'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Sale $sale)
    {
        $this->authorize('update', $sale);

        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0.01',
        ]);

        try {
            DB::transaction(function () use ($sale, $data) {
                $lockedSale = Sale::lockForUpdate()->findOrFail($sale->id);

                if ($lockedSale->status !== 'completed' || $lockedSale->has_pending_cancellation) {
                    throw new \RuntimeException('Una venta anulada o con anulación pendiente no puede editarse.');
                }

                $oldDetails = $lockedSale->details()->get();
                $productIds = $oldDetails->pluck('product_id')
                    ->merge(collect($data['items'])->pluck('product_id'))
                    ->unique()
                    ->sort()
                    ->values();
                $products = Product::whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($oldDetails as $detail) {
                    $product = $products->get($detail->product_id);
                    $product->stock += $detail->quantity;
                }

                $lockedSale->details()->delete();
                $total = 0;

                foreach ($data['items'] as $item) {
                    $product = $products->get((int) $item['product_id']);

                    if (! $product || $product->stock < $item['quantity']) {
                        $name = $product?->name ?? 'seleccionado';
                        throw new \RuntimeException("Stock insuficiente para {$name}.");
                    }

                    $subtotal = round($item['quantity'] * $item['price'], 2);
                    $total += $subtotal;
                    $lockedSale->details()->create([
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'cost_price' => $product->purchase_price,
                        'subtotal' => $subtotal,
                    ]);
                    $product->stock -= $item['quantity'];
                }

                foreach ($products as $product) {
                    $product->save();
                }

                $total = round($total, 2);
                $lockedSale->update([
                    'customer_id' => $data['customer_id'],
                    'total' => $total,
                    'tax' => $this->includedTax($total),
                ]);
                $this->syncSaleCashMovement($lockedSale, $total);
            });

            return redirect()->route('sales.show', $sale)
                ->with('success', 'Venta actualizada correctamente.');

        } catch (\Throwable $e) {
            return redirect()->route('sales.edit', $sale)
                ->withInput()
                ->with('error', 'Error al actualizar la venta: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Sale $sale)
    {
        $this->authorize('delete', $sale);

        $data = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = DB::transaction(function () use ($sale, $request, $data) {
                $lockedSale = Sale::lockForUpdate()->findOrFail($sale->id);

                if ($lockedSale->status !== 'completed') {
                    throw new \RuntimeException('Esta venta ya fue anulada.');
                }

                $reason = trim((string) ($data['cancellation_reason'] ?? ''));

                if (! $request->user()->isAdministrator()) {
                    if ($lockedSale->cancellation_requested_at !== null) {
                        throw new \RuntimeException('Esta venta ya tiene una solicitud de anulación pendiente.');
                    }

                    if ($reason === '') {
                        throw new \RuntimeException('Debes indicar el motivo de la anulación.');
                    }

                    $lockedSale->update([
                        'cancellation_requested_at' => now(),
                        'cancellation_requested_by' => $request->user()->id,
                        'cancellation_reason' => $reason,
                    ]);

                    return 'requested';
                }

                if ($reason === '') {
                    $reason = trim((string) $lockedSale->cancellation_reason);
                }

                if ($reason === '') {
                    throw new \RuntimeException('Debes indicar el motivo de la anulación.');
                }

                $details = $lockedSale->details()->get();
                $products = Product::whereIn('id', $details->pluck('product_id')->unique()->sort()->values())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($details as $detail) {
                    $product = $products->get($detail->product_id);
                    $product->stock += $detail->quantity;
                }

                foreach ($products as $product) {
                    $product->save();
                }

                $movement = CashBoxMovement::where('sale_id', $lockedSale->id)
                    ->where('type', 'entry')
                    ->where('status', 'posted')
                    ->lockForUpdate()
                    ->first();

                if ($movement) {
                    $cashBox = CashBox::lockForUpdate()->findOrFail($movement->cash_box_id);
                    $cashBox->total_entries = max(0, round((float) $cashBox->total_entries - (float) $movement->amount, 2));
                    $this->refreshClosingBalance($cashBox);
                    $movement->update(['status' => 'cancelled']);
                }

                $lockedSale->update([
                    'status' => 'cancelled',
                    'cancellation_requested_at' => $lockedSale->cancellation_requested_at ?? now(),
                    'cancellation_requested_by' => $lockedSale->cancellation_requested_by ?? $request->user()->id,
                    'cancelled_at' => now(),
                    'cancelled_by' => $request->user()->id,
                    'cancellation_reason' => $reason,
                ]);

                return 'cancelled';
            });

            if ($result === 'requested') {
                return redirect()->route('sales.index')
                    ->with('success', 'Solicitud de anulación enviada. Un administrador debe autorizarla.');
            }

            return redirect()->route('sales.index')
                ->with('success', 'Anulación autorizada. La boleta se conservó y el stock fue restaurado.');

        } catch (\Throwable $e) {
            return redirect()->route('sales.index')
                ->with('error', 'Error al anular la venta: '.$e->getMessage());
        }
    }

    /**
     * Search customers by document_id
     */
    public function searchCustomers(Request $request)
    {
        $query = $request->query('q', '');

        if (strlen($query) < 1) {
            return response()->json([]);
        }

        $customers = Customer::where('document_id', 'LIKE', '%'.$query.'%')
            ->orWhere('name', 'LIKE', '%'.$query.'%')
            ->select('id', 'document_id', 'name')
            ->limit(10)
            ->get();

        return response()->json($customers);
    }

    /**
     * Search products by code or name
     */
    public function searchProducts(Request $request)
    {
        $query = $request->query('q', '');

        if (strlen($query) < 1) {
            return response()->json([]);
        }

        $products = Product::where('stock', '>', 0)
            ->where(function ($q) use ($query) {
                $q->where('code', 'LIKE', '%'.$query.'%')
                    ->orWhere('name', 'LIKE', '%'.$query.'%')
                    ->orWhere('description', 'LIKE', '%'.$query.'%');
            })
            ->select('id', 'code', 'name', 'sale_price', 'stock')
            ->limit(15)
            ->get();

        return response()->json($products);
    }

    private function includedTax(float $total): float
    {
        return round($total - ($total / 1.18), 2);
    }

    private function resolveCustomer(?string $document, ?string $name): Customer
    {
        $document = trim((string) $document);
        $name = trim((string) $name);

        if ($document === '' && $name === '') {
            return Customer::firstOrCreate(
                ['document_id' => 'CONSUMIDOR-FINAL'],
                ['name' => 'Cliente general'],
            );
        }

        if ($document === '') {
            return Customer::create([
                'document_id' => 'ANON-'.Str::upper(Str::random(12)),
                'name' => $name,
            ]);
        }

        $customer = Customer::firstOrNew(['document_id' => $document]);
        $customer->name = $name !== '' ? $name : ($customer->name ?: 'Cliente');
        $customer->save();

        return $customer;
    }

    private function syncSaleCashMovement(Sale $sale, float $total): void
    {
        $movement = CashBoxMovement::where('sale_id', $sale->id)
            ->where('type', 'entry')
            ->where('status', 'posted')
            ->lockForUpdate()
            ->first();

        if (! $movement) {
            $cashBox = CashBox::currentOpenQuery()
                ->latest('opening_date')
                ->lockForUpdate()
                ->first();

            if (! $cashBox) {
                throw new \RuntimeException('La venta no tiene movimiento y la caja de la sucursal está cerrada.');
            }

            $movement = CashBoxMovement::create([
                'cash_box_id' => $cashBox->id,
                'user_id' => $sale->user_id,
                'type' => 'entry',
                'amount' => $total,
                'concept' => 'Venta',
                'description' => "Venta #{$sale->id}",
                'sale_id' => $sale->id,
            ]);
            $cashBox->total_entries = round((float) $cashBox->total_entries + $total, 2);
            $this->refreshClosingBalance($cashBox);

            return;
        }

        $cashBox = CashBox::lockForUpdate()->findOrFail($movement->cash_box_id);
        $difference = $total - (float) $movement->amount;
        $movement->update(['amount' => $total]);
        $cashBox->total_entries = round((float) $cashBox->total_entries + $difference, 2);
        $this->refreshClosingBalance($cashBox);
    }

    private function refreshClosingBalance(CashBox $cashBox): void
    {
        if ($cashBox->status === 'closed') {
            $cashBox->closing_balance = $cashBox->calculateClosingBalance();
        }

        $cashBox->save();
    }
}
