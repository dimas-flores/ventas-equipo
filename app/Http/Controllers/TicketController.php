<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorSVG;

class TicketController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->ensureAdministrator($request);
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->query('search', ''));
        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('tickets.index', compact('products', 'search'));
    }

    public function exportPdf(Request $request)
    {
        $this->ensureAdministrator($request);
        $this->authorize('viewAny', Product::class);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'show_price' => ['nullable', 'boolean'],
        ], [
            'items.required' => 'Selecciona al menos un producto.',
            'items.*.quantity.min' => 'La cantidad mínima es una etiqueta.',
            'items.*.quantity.max' => 'La cantidad máxima por producto es 500 etiquetas.',
        ]);

        $items = collect($data['items'])->values();
        $totalLabels = (int) $items->sum('quantity');

        if ($totalLabels > 500) {
            throw ValidationException::withMessages([
                'items' => 'Puedes exportar un máximo de 500 etiquetas por PDF.',
            ]);
        }

        $products = Product::whereIn('id', $items->pluck('product_id'))
            ->get()
            ->keyBy('id');
        $generator = new BarcodeGeneratorSVG;
        $labels = [];

        foreach ($items as $item) {
            $product = $products->get((int) $item['product_id']);
            $barcode = $generator->getBarcode(
                $product->code,
                BarcodeGenerator::TYPE_CODE_128,
                1.5,
                52,
            );

            for ($copy = 0; $copy < (int) $item['quantity']; $copy++) {
                $labels[] = [
                    'name' => $product->name,
                    'code' => $product->code,
                    'price' => (float) $product->sale_price,
                    'barcode' => 'data:image/svg+xml;base64,'.base64_encode($barcode),
                ];
            }
        }

        return Pdf::loadView('tickets.pdf', [
            'pages' => array_chunk($labels, 24),
            'showPrice' => $request->boolean('show_price'),
        ])->setPaper('a4', 'portrait')
            ->download('etiquetas-'.now()->format('Ymd-His').'.pdf');
    }

    private function ensureAdministrator(Request $request): void
    {
        abort_unless($request->user()?->canAccessModule('tickets'), 403);
    }
}
