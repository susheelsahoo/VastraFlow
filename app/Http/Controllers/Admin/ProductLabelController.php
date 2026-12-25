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

        return $this->renderLabels(
            $request,
            $product,
            $backUrl,
            route('admin.products.labels', $product),
        );
    }

    public function showForImport(Request $request, ProductImportBatch $batch, Product $product): View
    {
        Gate::authorize('create', Product::class);

        abort_unless((int) $product->product_import_batch_id === (int) $batch->getKey(), 404);

        $previewItem = collect($batch->preview_data['items'] ?? [])
            ->first(fn (array $item): bool => (int) ($item['product_id'] ?? 0) === (int) $product->getKey());

        return $this->renderLabels(
            $request,
            $product,
            route('admin.products.import-batches.show', $batch).'#product-'.$product->getKey(),
            route('admin.products.import-batches.products.labels', [$batch, $product]),
            $previewItem['variants'] ?? [],
        );
    }

    /**
     * @param  list<array{barcode: string, store_one_quantity: int, store_two_quantity: int}>|null  $importVariants
     */
    private function renderLabels(
        Request $request,
        Product $product,
        string $backUrl,
        string $formUrl,
        ?array $importVariants = null,
    ): View {
        $variants = $product->variants()
            ->where('is_active', true)
            ->orderBy('size')
            ->orderBy('colour')
            ->get();
        $importQuantities = collect($importVariants ?? [])
            ->keyBy('barcode');
        $storeQuantities = $importVariants === null
            ? null
            : $variants->mapWithKeys(function ($variant) use ($importQuantities): array {
                $importVariant = $importQuantities->get($variant->barcode);

                return [$variant->getKey() => [
                    'store_one' => (int) ($importVariant['store_one_quantity'] ?? 0),
                    'store_two' => (int) ($importVariant['store_two_quantity'] ?? 0),
                ]];
            })->all();
        $quantities = $variants->mapWithKeys(function ($variant) use ($storeQuantities): array {
            $quantity = $storeQuantities === null
                ? 1
                : $storeQuantities[$variant->getKey()]['store_one'] + $storeQuantities[$variant->getKey()]['store_two'];

            return [$variant->getKey() => $quantity];
        })->all();
        $labels = [];
        $suggestedLabelCount = array_sum($quantities);
        $shouldPreviewSuggestedLabels = $importVariants !== null
            && $suggestedLabelCount > 0
            && $suggestedLabelCount <= 500;

        if ($request->boolean('preview') || $shouldPreviewSuggestedLabels) {
            $submittedQuantities = $request->boolean('preview')
                ? $request->validate([
                    'quantities' => ['required', 'array'],
                    'quantities.*' => ['required', 'integer', 'between:0,500'],
                ])['quantities']
                : $quantities;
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
            'formUrl' => $formUrl,
            'storeQuantities' => $storeQuantities,
            'suggestedLabelCount' => $suggestedLabelCount,
        ]);
    }
}
