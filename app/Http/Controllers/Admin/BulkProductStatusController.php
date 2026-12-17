<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalogue\BulkChangeProductStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkUpdateProductStatusRequest;
use Illuminate\Http\RedirectResponse;

class BulkProductStatusController extends Controller
{
    public function __invoke(
        BulkUpdateProductStatusRequest $request,
        BulkChangeProductStatus $bulkChangeProductStatus,
    ): RedirectResponse {
        $attributes = $request->validated();
        $status = ProductStatus::from($attributes['status']);
        $updatedCount = $bulkChangeProductStatus->handle(
            array_map('intval', $attributes['product_ids']),
            $status,
            $request->user(),
            $request,
        );
        $message = $updatedCount > 0
            ? number_format($updatedCount).' '.str('product')->plural($updatedCount).' changed to '.$status->label().'.'
            : 'The selected products already have '.$status->label().' status.';

        return redirect()->route('admin.catalogue.index', $request->query())
            ->with('success', $message);
    }
}
