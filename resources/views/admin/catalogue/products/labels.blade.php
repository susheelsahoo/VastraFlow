<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Barcode labels · {{ $product->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f5f4f1; color: #26221e; font-family: Arial, sans-serif; }
        .label-controls { width: min(760px, 100%); margin: 0 auto 24px; padding: 24px; border: 1px solid #dedbd5; border-radius: 12px; background: #fff; }
        .label-controls h1 { margin: 0 0 6px; font-size: 1.4rem; }
        .label-controls p { margin: 0 0 18px; color: #6c665f; }
        .variant-list { width: 100%; border-collapse: collapse; }
        .variant-list th, .variant-list td { padding: 10px 8px; border-bottom: 1px solid #eeeae4; text-align: left; }
        .variant-list th:last-child, .variant-list td:last-child { width: 112px; text-align: right; }
        .variant-list input { width: 86px; padding: 7px; border: 1px solid #ccc6bd; border-radius: 6px; text-align: right; }
        .label-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 18px; }
        .label-actions a, .label-actions button { padding: 9px 14px; border: 1px solid #782d3e; border-radius: 6px; background: #782d3e; color: #fff; font-size: .9rem; text-decoration: none; cursor: pointer; }
        .label-actions a { border-color: #d4cec6; background: #fff; color: #34302c; }
        .label-errors { margin: 14px 0; color: #a32424; }
        .label-sheet { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 4mm; }
        .barcode-label { width: 50mm; height: 25mm; padding: 1mm 2mm; overflow: hidden; background: #fff; color: #000; display: flex; flex-direction: column; justify-content: space-between; font-family: Arial, sans-serif; }
        .label-product { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: 7pt; font-weight: 700; line-height: 1.1; }
        .label-variant { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: 6pt; line-height: 1.1; }
        .label-barcode { display: block; width: 100%; height: 8mm; object-fit: fill; }
        .label-barcode-value { text-align: center; font-family: monospace; font-size: 5.5pt; line-height: 1; }
        .label-footer { display: flex; justify-content: space-between; gap: 2mm; overflow: hidden; font-size: 5.5pt; line-height: 1; }
        .label-sku { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        .label-price { flex: none; font-weight: 700; }
        @page { size: 50mm 25mm; margin: 0; }
        @media print {
            body { padding: 0; background: #fff; }
            .label-controls { display: none !important; }
            .label-sheet { display: block; }
            .barcode-label { margin: 0; break-after: page; page-break-after: always; }
            .barcode-label:last-child { break-after: auto; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <main>
        <section class="label-controls" aria-labelledby="labels-heading">
            <h1 id="labels-heading">Print barcode labels</h1>
            <p>{{ $product->name }} · Code 128 · 50 × 25 mm.
                @if ($storeQuantities !== null)
                    Label counts default to Store 1 + Store 2.
                @else
                    Enter the number of labels for each active variant.
                @endif
            </p>

            @if ($storeQuantities !== null && $suggestedLabelCount === 0 && $labels === [])
                <p role="status">No opening stock is listed for this product. Enter label counts below if you still need labels.</p>
            @elseif ($storeQuantities !== null && $suggestedLabelCount > 500 && $labels === [])
                <p class="label-errors" role="status">The combined store quantity is {{ number_format($suggestedLabelCount) }}. Reduce the counts to 500 labels or fewer for each print run.</p>
            @endif

            @if ($errors->any())
                <div class="label-errors" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if ($variants->isEmpty())
                <p>This product has no active variants to label.</p>
            @else
                <form method="GET" action="{{ $formUrl }}">
                    <input type="hidden" name="preview" value="1">
                    <table class="variant-list">
                        <thead>
                            <tr>
                                <th>Variant</th>
                                @if ($storeQuantities !== null)
                                    <th>Store 1</th><th>Store 2</th>
                                @endif
                                <th>SKU</th><th>Barcode</th><th>Labels</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($variants as $variant)
                                <tr>
                                    <td>{{ $variant->size }} · {{ $variant->colour }}</td>
                                    @if ($storeQuantities !== null)
                                        <td>{{ number_format($storeQuantities[$variant->id]['store_one']) }}</td>
                                        <td>{{ number_format($storeQuantities[$variant->id]['store_two']) }}</td>
                                    @endif
                                    <td>{{ $variant->sku }}</td>
                                    <td>{{ $variant->barcode }}</td>
                                    <td><input type="number" name="quantities[{{ $variant->id }}]" min="0" max="500" value="{{ $quantities[$variant->id] ?? 0 }}" aria-label="Number of labels for {{ $variant->size }} {{ $variant->colour }}"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="label-actions">
                        <a href="{{ $backUrl }}">Back</a>
                        <button type="submit">Preview labels</button>
                        @if ($labels !== [])
                            <button type="button" onclick="window.print()">Print {{ count($labels) }} labels</button>
                        @endif
                    </div>
                </form>
            @endif
        </section>

        @if ($labels !== [])
            <section class="label-sheet" aria-label="Barcode label preview">
                @foreach ($labels as $label)
                    <article class="barcode-label">
                        <div class="label-product">{{ $product->name }}</div>
                        <div class="label-variant">{{ $label['variant']->size }} · {{ $label['variant']->colour }}</div>
                        <img class="label-barcode" src="{{ $label['barcode_data'] }}" alt="Code 128 barcode {{ $label['variant']->barcode }}">
                        <div class="label-barcode-value">{{ $label['variant']->barcode }}</div>
                        <div class="label-footer"><span class="label-sku">SKU {{ $label['variant']->sku }}</span><span class="label-price">₹{{ number_format((float) $product->price, 2) }}</span></div>
                    </article>
                @endforeach
            </section>
        @endif
    </main>
</body>
</html>
