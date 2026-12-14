<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalogue\ApproveImportedProduct;
use App\Actions\Catalogue\DiscardProductImportBatch;
use App\Actions\Catalogue\PrepareLegacyProductImportBatch;
use App\Actions\Catalogue\ProductImportTemplate;
use App\Actions\Catalogue\ReconcileProductImportBatch;
use App\Actions\Catalogue\StageProductImport;
use App\Enums\ProductImportBatchStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportProductsRequest;
use App\Models\Product;
use App\Models\ProductImportBatch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('admin.catalogue.products.import', [
            'pendingBatches' => ProductImportBatch::query()
                ->with('creator:id,name')
                ->whereIn('status', [
                    ProductImportBatchStatus::PendingReview->value,
                    ProductImportBatchStatus::PartiallyApproved->value,
                ])
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }

    public function show(ProductImportBatch $batch, ReconcileProductImportBatch $reconcileProductImportBatch): View
    {
        Gate::authorize('create', Product::class);

        $batch->load('creator:id,name');
        $items = $batch->preview_data['items'] ?? [];
        $isLegacy = $batch->file_path !== null
            && $items !== []
            && ! collect($items)->contains(fn (array $item): bool => isset($item['product_id']));
        $isHistorical = $batch->file_path === null
            && $items !== []
            && ! collect($items)->contains(fn (array $item): bool => isset($item['product_id']));
        $productIds = array_column($items, 'product_id');
        $products = Product::withTrashed()->whereKey($productIds)->get()->keyBy('id');
        $pendingCount = $products->filter(fn (Product $product): bool => ! $product->trashed()
            && $product->status === ProductStatus::PendingReview)->count();
        $approvedCount = $isHistorical && $batch->status === ProductImportBatchStatus::Committed
            ? $batch->product_count
            : $products->filter(fn (Product $product): bool => ! $product->trashed()
                && $product->status === ProductStatus::Draft)->count();

        return view('admin.catalogue.products.import-review', [
            'batch' => $batch,
            'productsById' => $products,
            'pendingCount' => $isLegacy ? $batch->product_count : $pendingCount,
            'approvedCount' => $approvedCount,
            'isLegacy' => $isLegacy,
            'isHistorical' => $isHistorical,
            'reconciliation' => $reconcileProductImportBatch->handle($batch),
        ]);
    }

    public function prepareLegacy(
        ProductImportBatch $batch,
        PrepareLegacyProductImportBatch $prepareLegacyProductImportBatch,
        Request $request,
    ): RedirectResponse {
        Gate::authorize('create', Product::class);

        try {
            $prepareLegacyProductImportBatch->handle($batch, $request->user(), $request);
        } catch (ValidationException $exception) {
            return redirect()->route('admin.products.import-batches.show', $batch)
                ->withErrors($exception->errors());
        }

        return redirect()->route('admin.products.import-batches.show', $batch)
            ->with('success', 'This earlier upload is ready for product-by-product review.');
    }

    public function template(ProductImportTemplate $template): StreamedResponse
    {
        Gate::authorize('viewAny', Product::class);

        return $template->download();
    }

    public function store(
        ImportProductsRequest $request,
        StageProductImport $stageProductImport,
    ): RedirectResponse {
        $batch = $stageProductImport->handle(
            $request->file('file'),
            $request->user(),
            $request,
        );

        return redirect()->route('admin.products.import-batches.show', $batch)
            ->with('success', 'Products were uploaded as Pending Review. Approve each one to move it to Draft.');
    }

    public function approve(
        ProductImportBatch $batch,
        Product $product,
        ApproveImportedProduct $approveImportedProduct,
        Request $request,
    ): RedirectResponse {
        Gate::authorize('create', Product::class);

        try {
            $approveImportedProduct->handle($batch, $product, $request->user(), $request);
        } catch (ValidationException $exception) {
            return redirect()->route('admin.products.import-batches.show', $batch)
                ->withErrors($exception->errors());
        }

        return redirect()->route('admin.products.import-batches.show', $batch)
            ->with('success', 'Product approved and moved to Draft with its opening stock.');
    }

    public function discard(
        ProductImportBatch $batch,
        DiscardProductImportBatch $discardProductImportBatch,
        Request $request,
    ): RedirectResponse {
        Gate::authorize('create', Product::class);

        try {
            $removedCount = $discardProductImportBatch->handle($batch, $request->user(), $request);
        } catch (ValidationException $exception) {
            return redirect()->route('admin.products.import-batches.show', $batch)
                ->withErrors($exception->errors());
        }

        return redirect()->route('admin.products.import-batches.show', $batch->refresh())
            ->with('success', $removedCount === 0
                ? 'The earlier staged workbook was discarded.'
                : number_format($removedCount).' pending '.str('product')->plural($removedCount)
                    .' removed. Previously approved Draft products were kept.');
    }
}
