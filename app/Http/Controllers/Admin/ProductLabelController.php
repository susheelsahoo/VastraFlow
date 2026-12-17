<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImportBatch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

class ProductLabelController extends Controller
{
    public function show(Request $request, Product $product): View
    {
        Gate::authorize('view', $product);

        $backUrl = $product->product_import_batch_id === null
            ? route('admin.products.edit', $product)
            : route('admin.products.import-batches.show', $product->product_import_batch_id)
                .'#product-'.$product->getKey();

        return $this->renderLabels($request, $product, $backUrl);
    }

    public function showForImport(Request $request, ProductImportBatch $batch, Product $product): View
    {
        Gate::authorize('create', Product::class);

        abort_unless((int) $product->product_import_batch_id === (int) $batch->getKey(), 404);

        return $this->renderLabels(
            $request,
            $product,
            route('admin.products.import-batches.show', $batch).'#product-'.$product->getKey(),
        );
    }

    private function renderLabels(Request $request, Product $product, string $backUrl): View
    {
        $variants = $product->variants()
            ->where('is_active', true)
            ->orderBy('size')
            ->orderBy('colour')
            ->get();
        $quantities = $variants->mapWithKeys(fn ($variant): array => [$variant->getKey() => 1])->all();
        $labels = [];

        if ($request->boolean('preview')) {
            $validated = $request->validate([
                'quantities' => ['required', 'array'],
                'quantities.*' => ['required', 'integer', 'between:0,100'],
            ]);
            $submittedQuantities = $validated['quantities'];
            $variantIds = $variants->modelKeys();

            if (array_diff(array_map('intval', array_keys($submittedQuantities)), $variantIds) !== []) {
                throw ValidationException::withMessages([
                    'quantities' => 'Choose label counts only for active variants in this product.',
                ]);
            }

            $quantities = [];
            foreach ($variants as $variant) {
                $quantities[$variant->getKey()] = (int) ($submittedQuantities[$variant->getKey()] ?? 0);
            }
            $labelCount = array_sum($quantities);
            if ($labelCount < 1 || $labelCount > 500) {
                throw ValidationException::withMessages([
                    'quantities' => 'Choose between 1 and 500 labels to print at a time.',
                ]);
            }

            $renderer = (new SvgRenderer)
                ->setSvgType(SvgRenderer::TYPE_SVG_INLINE)
                ->setMargins(10, 0);
            foreach ($variants as $variant) {
                $quantity = $quantities[$variant->getKey()];
                if ($quantity === 0) {
                    continue;
                }

                $barcodeData = (new TypeCode128)->getBarcode($variant->barcode);
                $barcode = base64_encode($renderer->render($barcodeData, $barcodeData->getWidth(), 32));
                for ($index = 0; $index < $quantity; $index++) {
                    $labels[] = [
                        'variant' => $variant,
                        'barcode_data' => 'data:image/svg+xml;base64,'.$barcode,
                    ];
                }
            }
        }

        return view('admin.catalogue.products.labels', [
            'product' => $product,
            'variants' => $variants,
            'quantities' => $quantities,
            'labels' => $labels,
            'backUrl' => $backUrl,
        ]);
    }
}
