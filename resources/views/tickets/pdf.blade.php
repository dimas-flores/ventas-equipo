<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #111;
            font-family: DejaVu Sans, sans-serif;
        }

        .sheet {
            width: 194mm;
            min-height: 281mm;
            page-break-after: always;
        }

        .sheet:last-child {
            page-break-after: auto;
        }

        table {
            width: 100%;
            border-spacing: 2mm;
            table-layout: fixed;
        }

        td {
            width: 62mm;
            height: 28mm;
            padding: 0;
            vertical-align: top;
        }

        .label {
            width: 100%;
            height: 28mm;
            overflow: hidden;
            padding: 1.5mm 2mm;
            border: 0.2mm dashed #a3a3a3;
            text-align: center;
        }

        .name {
            height: 4mm;
            overflow: hidden;
            margin: 0 0 0.5mm;
            font-size: 7.5pt;
            font-weight: bold;
            line-height: 4mm;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .barcode {
            display: block;
            width: 54mm;
            height: 14mm;
            margin: 0 auto;
        }

        .code {
            margin: 0.4mm 0 0;
            font-family: DejaVu Sans Mono, monospace;
            font-size: 7pt;
            line-height: 3mm;
        }

        .price {
            margin: 0;
            font-size: 9pt;
            font-weight: bold;
            line-height: 3.5mm;
        }
    </style>
</head>
<body>
    @foreach($pages as $page)
        <div class="sheet">
            <table>
                @foreach(array_chunk($page, 3) as $row)
                    <tr>
                        @foreach($row as $label)
                            <td>
                                <div class="label">
                                    <p class="name">{{ \Illuminate\Support\Str::limit($label['name'], 38) }}</p>
                                    <img class="barcode" src="{{ $label['barcode'] }}" alt="Código {{ $label['code'] }}">
                                    <p class="code">{{ $label['code'] }}</p>
                                    @if($showPrice)
                                        <p class="price">S/. {{ number_format($label['price'], 2) }}</p>
                                    @endif
                                </div>
                            </td>
                        @endforeach
                        @for($empty = count($row); $empty < 3; $empty++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach
</body>
</html>
