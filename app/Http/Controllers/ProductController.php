<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Product;
use App\Services\ProductIntakeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', 'in:low_stock,out_of_stock,in_stock'],
            'sort' => ['nullable', 'in:newest,name,price_asc,price_desc,stock_asc'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
        ]);

        $search = trim((string) ($data['search'] ?? ''));
        $filter = $data['filter'] ?? '';
        $sort = $data['sort'] ?? 'newest';
        $minPrice = $data['min_price'] ?? null;
        $maxPrice = $data['max_price'] ?? null;

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            })
            ->when($filter === 'low_stock', fn ($query) => $query->whereColumn('stock', '<=', 'min_stock'))
            ->when($filter === 'out_of_stock', fn ($query) => $query->where('stock', '<=', 0))
            ->when($filter === 'in_stock', fn ($query) => $query->whereColumn('stock', '>', 'min_stock'))
            ->when($minPrice !== null, fn ($query) => $query->where('sale_price', '>=', $minPrice))
            ->when($maxPrice !== null, fn ($query) => $query->where('sale_price', '<=', $maxPrice))
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc('id'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('sale_price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('sale_price'))
            ->when($sort === 'stock_asc', fn ($query) => $query->orderBy('stock'))
            ->paginate(15)
            ->withQueryString();

        // If it is an AJAX request, returns only the table
        if ($request->ajax()) {
            return view('products.partials.table', compact('products', 'search', 'filter', 'sort', 'minPrice', 'maxPrice'));
        }

        return view('products.index', compact('products', 'search', 'filter', 'sort', 'minPrice', 'maxPrice'));
    }

    public function lowStockPdf(Request $request)
    {
        $this->authorize('viewAny', Product::class);
        abort_unless($request->user()->canAccessModule('products'), 403);

        $products = Product::query()
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        return Pdf::loadView('products.low-stock-pdf', [
            'products' => $products,
            'business' => CompanyProfile::query()->first(),
        ])->setPaper('a4', 'portrait')
            ->download('productos-bajo-stock-'.now()->format('Ymd-His').'.pdf');
    }

    // Other resource methods (create, store, show, edit, update, destroy) can be added here
    public function create()
    {
        $this->authorize('create', Product::class);

        return view('products.partials.create');
    }

    public function intakeSearch(Request $request)
    {
        $this->authorize('create', Product::class);

        $search = trim((string) $request->query('q'));
        if ($search === '') {
            return response()->json([]);
        }

        return response()->json(
            Product::query()
                ->where(function ($query) use ($search) {
                    $query->where('code', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                })
                ->orderByRaw('CASE WHEN code = ? THEN 0 ELSE 1 END', [Str::upper($search)])
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'code', 'name', 'description', 'purchase_price', 'sale_price', 'stock'])
        );
    }

    public function store(Request $request, ProductIntakeService $intakeService)
    {
        $this->authorize('create', Product::class);

        $normalizedProducts = collect($request->input('products', []))
            ->map(function (array $product) {
                $product['code'] = filled($product['code'] ?? null)
                    ? Str::upper(trim($product['code']))
                    : null;

                return $product;
            })
            ->values()
            ->all();
        $request->merge(['products' => $normalizedProducts]);

        $data = $request->validate(
            [
                'products' => 'required|array|min:1',
                'products.*.product_id' => ['nullable', 'integer', 'exists:products,id', 'distinct'],
                'products.*.code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9._-]+$/', 'distinct'],
                'products.*.name' => 'required|string|max:255',
                'products.*.description' => 'nullable|string',
                'products.*.purchase_price' => 'required|numeric|min:0.01',
                'products.*.sale_price' => 'required|numeric|min:0.01',
                'products.*.stock' => 'required|integer|min:1',
                'products.*.batch_number' => 'nullable|string|max:50',
                'products.*.expiry_date' => 'nullable|date|after:today',
                'purchase_notes' => 'nullable|string|max:500',
            ],
            [
                'products.*.expiry_date.after' => 'La fecha de vencimiento del producto n.º :position debe ser posterior a hoy.',
            ],
        );

        try {
            $summary = $intakeService->register(
                $data['products'],
                $request->user(),
                $data['purchase_notes'] ?? null,
            );
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('products.index')
            ->with('clear_product_intake_draft', true)
            ->with('success', sprintf(
                'Ingreso %s registrado: %d productos, %d unidades y costo total S/. %s.',
                $summary['reference'],
                $summary['products'],
                $summary['units'],
                number_format($summary['total'], 2),
            ));
    }

    public function show(Product $product)
    {
        $this->authorize('view', $product);

        return view('products.partials.barcode', compact('product'));
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $this->authorize('update', $product);

        return view('products.partials.edit', compact('product'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $this->authorize('update', $product);

        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9._-]+$/', 'unique:products,code,'.$id],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0.01',
        ]);

        $product->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'purchase_price' => $data['purchase_price'],
            'sale_price' => $data['sale_price'],
        ]);

        return redirect()->route('products.index')->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $this->authorize('delete', $product);
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Producto eliminado correctamente.');
    }
}
