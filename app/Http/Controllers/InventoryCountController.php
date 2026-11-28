<?php

namespace App\Http\Controllers;

use App\Models\InventoryCount;
use App\Models\InventoryCountItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryCountController extends Controller
{
    public function index()
    {
        $this->ensureAdministrator();

        $inventoryCounts = InventoryCount::with(['startedBy', 'completedBy'])
            ->latest()
            ->paginate(15);

        return view('inventory-counts.index', compact('inventoryCounts'));
    }

    public function create()
    {
        $this->ensureAdministrator();

        return view('inventory-counts.create');
    }

    public function store(Request $request)
    {
        $this->ensureAdministrator();

        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:100', 'unique:inventory_counts,reference'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $products = Product::orderBy('name')->get(['id', 'stock']);

        if ($products->isEmpty()) {
            return redirect()->route('products.create')
                ->with('error', 'Registra al menos un producto antes de iniciar un inventario.');
        }

        $inventoryCount = DB::transaction(function () use ($data, $products) {
            $count = InventoryCount::create([
                'reference' => $data['reference'] ?? 'INV-'.now()->format('Ymd-His'),
                'notes' => $data['notes'] ?? null,
                'started_by' => auth()->id(),
            ]);

            $count->items()->createMany($products->map(fn (Product $product) => [
                'product_id' => $product->id,
                'theoretical_quantity' => $product->stock,
            ])->all());

            return $count;
        });

        return redirect()->route('inventory-counts.edit', $inventoryCount)
            ->with('success', 'Inventario iniciado. Registra el conteo físico antes de confirmarlo.');
    }

    public function show(InventoryCount $inventoryCount)
    {
        $this->ensureAdministrator();

        $inventoryCount->load(['items.product', 'startedBy', 'completedBy']);

        return view('inventory-counts.show', compact('inventoryCount'));
    }

    public function edit(InventoryCount $inventoryCount)
    {
        $this->ensureAdministrator();

        if ($inventoryCount->status !== 'draft') {
            return redirect()->route('inventory-counts.show', $inventoryCount)
                ->with('error', 'Un inventario confirmado no puede modificarse.');
        }

        $inventoryCount->load('items.product');

        return view('inventory-counts.edit', compact('inventoryCount'));
    }

    public function update(Request $request, InventoryCount $inventoryCount)
    {
        $this->ensureAdministrator();

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
            'items.*.counted_quantity' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            DB::transaction(function () use ($inventoryCount, $data) {
                $count = InventoryCount::lockForUpdate()->findOrFail($inventoryCount->id);

                if ($count->status !== 'draft') {
                    throw new \RuntimeException('Un inventario confirmado no puede modificarse.');
                }

                $count->update(['notes' => $data['notes'] ?? null]);

                $items = InventoryCountItem::where('inventory_count_id', $count->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($items as $item) {
                    $value = $data['items'][$item->id]['counted_quantity'] ?? null;
                    $item->update(['counted_quantity' => $value === '' ? null : $value]);
                }
            });
        } catch (\RuntimeException $exception) {
            return redirect()->route('inventory-counts.show', $inventoryCount)
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('inventory-counts.edit', $inventoryCount)
            ->with('success', 'Conteos físicos guardados. Revisa los datos y confirma el ajuste cuando termines.');
    }

    public function complete(InventoryCount $inventoryCount)
    {
        $this->ensureAdministrator();

        try {
            DB::transaction(function () use ($inventoryCount) {
                $count = InventoryCount::lockForUpdate()->findOrFail($inventoryCount->id);

                if ($count->status !== 'draft') {
                    throw new \RuntimeException('Este inventario ya fue confirmado.');
                }

                $items = InventoryCountItem::where('inventory_count_id', $count->id)
                    ->with('product')
                    ->lockForUpdate()
                    ->get();

                if ($items->contains(fn (InventoryCountItem $item) => $item->counted_quantity === null)) {
                    throw new \RuntimeException('Debes registrar el conteo físico de todos los productos antes de confirmar.');
                }

                foreach ($items as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    $stockBefore = $product->stock;
                    $difference = $item->counted_quantity - $item->theoretical_quantity;
                    $stockAfter = $stockBefore + $difference;

                    if ($stockAfter < 0) {
                        throw new \RuntimeException(
                            "No se puede aplicar el conteo de {$product->name}: el stock cambió y el ajuste lo dejaría negativo."
                        );
                    }

                    $item->update([
                        'difference' => $difference,
                    ]);

                    if ($difference !== 0) {
                        $product->update(['stock' => $stockAfter]);

                        InventoryMovement::create([
                            'product_id' => $product->id,
                            'inventory_count_id' => $count->id,
                            'user_id' => auth()->id(),
                            'type' => 'physical_count_adjustment',
                            'quantity_change' => $difference,
                            'stock_before' => $stockBefore,
                            'stock_after' => $stockAfter,
                            'reason' => 'Ajuste por inventario físico '.$count->reference,
                        ]);
                    }
                }

                $count->update([
                    'status' => 'completed',
                    'completed_by' => auth()->id(),
                    'completed_at' => now(),
                ]);
            });
        } catch (\RuntimeException $exception) {
            return redirect()->route('inventory-counts.edit', $inventoryCount)
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('inventory-counts.show', $inventoryCount)
            ->with('success', 'Inventario confirmado. Los ajustes quedaron registrados en el kardex.');
    }

    private function ensureAdministrator(): void
    {
        abort_unless(auth()->user()?->canAccessModule('inventory'), 403);
    }
}
