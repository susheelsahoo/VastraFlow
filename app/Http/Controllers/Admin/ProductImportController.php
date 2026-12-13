<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Catalogue\ImportProductsFromSpreadsheet;
use App\Actions\Catalogue\ProductImportTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportProductsRequest;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('admin.catalogue.products.import');
    }

    public function template(ProductImportTemplate $template): StreamedResponse
    {
        Gate::authorize('viewAny', Product::class);

        return $template->download();
    }

    public function store(
        ImportProductsRequest $request,
        ImportProductsFromSpreadsheet $importProducts,
    ): RedirectResponse {
        $result = $importProducts->handle(
            $request->file('file'),
            $request->user(),
            $request,
        );

        return redirect()->route('admin.products.import-form')
            ->with('success', number_format($result['products']).' '.str('product')->plural($result['products'])
                .' and '.number_format($result['variants']).' '.str('variant')->plural($result['variants'])
                .' imported as Draft. Review each product and publish it when ready.');
    }
}
