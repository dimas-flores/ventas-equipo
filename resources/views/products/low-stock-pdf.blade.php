<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Productos con bajo stock</title>
    <style>
        @page { margin: 28px; }
        body { color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { margin: 0; color: #0f172a; font-size: 20px; }
        .meta { margin: 5px 0 18px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th { padding: 8px; background: #0f2742; color: #fff; font-size: 9px; text-align: left; text-transform: uppercase; }
        td { padding: 8px; border-bottom: 1px solid #dbe3ec; }
        .number { text-align: right; }
        .danger { color: #b91c1c; font-weight: bold; }
        .empty { padding: 24px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <h1>{{ $business?->name ?? config('app.name', 'DevVentas') }}</h1>
    <div class="meta">Productos con bajo stock · Generado el {{ now()->format('d/m/Y H:i') }} · {{ $products->count() }} producto(s)</div>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Producto</th>
                <th class="number">Stock actual</th>
                <th class="number">Stock mínimo</th>
                <th class="number">Faltante sugerido</th>
            </tr>
        </thead>
        <tbody>
            @forelse($products as $product)
                <tr>
                    <td>{{ $product->code }}</td>
                    <td>{{ $product->name }}</td>
                    <td class="number danger">{{ number_format($product->stock) }}</td>
                    <td class="number">{{ number_format($product->min_stock) }}</td>
                    <td class="number">{{ number_format(max(0, $product->min_stock - $product->stock)) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">No hay productos con bajo stock.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
