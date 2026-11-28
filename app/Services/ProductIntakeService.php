<?php

namespace App\Services;

use App\Models\InventoryCount;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductIntakeService
{
    public function __construct(private readonly ProductCodeGenerator $codeGenerator) {}

    /**
     * @return array{products:int, units:int, total:float, reference:string}
     */
    public function register(array $items, User $user, ?string $notes = null): array
    {
        return DB::transaction(function () use ($items, $user, $notes) {
            $reference = 'COMPRA-'.now()->format('Ymd-His').'-'.Str::upper(Str::random(4));
            $draftCounts = InventoryCount::where('status', 'draft')
                ->lockForUpdate()
                ->get();
            $totalUnits = 0;
            $totalCost = 0.0;

            $requestedIds = collect($items)
                ->pluck('product_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();
            $requestedCodes = collect($items)
                ->pluck('code')
                ->filter(fn ($code) => filled($code))
                ->map(fn ($code) => Str::upper(trim($code)))
                ->unique()
                ->sort()
                ->values();
            $existingProducts = Product::query()
                ->whereIn('id', $requestedIds)
                ->orWhereIn('code', $requestedCodes)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $productsById = $existingProducts->keyBy('id');
            $productsByCode = $existingProducts->keyBy('code');

            foreach ($items as $item) {
                $code = filled($item['code'] ?? null)
                    ? Str::upper(trim($item['code']))
                    : $this->codeGenerator->generate($item['name']);
                $quantity = (int) $item['stock'];
                $purchasePrice = round((float) $item['purchase_price'], 2);
                $salePrice = round((float) $item['sale_price'], 2);
                $product = filled($item['product_id'] ?? null)
                    ? $productsById->get((int) $item['product_id'])
                    : $productsByCode->get($code);
                $isNewProduct = ! $product;
                $stockBefore = $product?->stock ?? 0;

                if ($product) {
                    $stockAfter = $stockBefore + $quantity;
                    $weightedCost = (($stockBefore * (float) $product->purchase_price) + ($quantity * $purchasePrice)) / $stockAfter;
                    $product->update([
                        'name' => $item['name'],
                        'description' => $item['description'] ?? null,
                        'purchase_price' => round($weightedCost, 2),
                        'sale_price' => $salePrice,
                        'stock' => $stockAfter,
                    ]);
                } else {
                    $product = Product::create([
                        'code' => $code,
                        'name' => $item['name'],
                        'description' => $item['description'] ?? null,
                        'purchase_price' => $purchasePrice,
                        'sale_price' => $salePrice,
                        'stock' => $quantity,
                        'min_stock' => 5,
                    ]);
                    $stockAfter = $quantity;
                    $productsById->put($product->id, $product);
                    $productsByCode->put($product->code, $product);
                }

                if (filled($item['batch_number'] ?? null) || filled($item['expiry_date'] ?? null)) {
                    $product->batches()->create([
                        'batch_number' => filled($item['batch_number'] ?? null) ? trim($item['batch_number']) : null,
                        'quantity' => $quantity,
                        'expiry_date' => $item['expiry_date'] ?? null,
                    ]);
                }

                InventoryMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'type' => 'purchase_entry',
                    'quantity_change' => $quantity,
                    'unit_cost' => $purchasePrice,
                    'total_cost' => round($purchasePrice * $quantity, 2),
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'reason' => trim("Ingreso {$reference}".($notes ? ' — '.$notes : '')),
                    'reference' => $reference,
                ]);

                if ($isNewProduct) {
                    foreach ($draftCounts as $draftCount) {
                        $draftCount->items()->create([
                            'product_id' => $product->id,
                            'theoretical_quantity' => $quantity,
                        ]);
                    }
                }

                $totalUnits += $quantity;
                $totalCost += $purchasePrice * $quantity;
            }

            $totalCost = round($totalCost, 2);

            return [
                'products' => count($items),
                'units' => $totalUnits,
                'total' => $totalCost,
                'reference' => $reference,
            ];
        });
    }
}
