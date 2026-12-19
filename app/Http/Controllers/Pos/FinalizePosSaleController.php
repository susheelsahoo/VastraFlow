<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\FinalizePosSale;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FinalizePosSaleRequest;
use Illuminate\Http\RedirectResponse;

class FinalizePosSaleController extends Controller
{
    public function __invoke(FinalizePosSaleRequest $request, FinalizePosSale $finalizeSale): RedirectResponse
    {
        $sale = $finalizeSale->handle($request->user(), $request->validated(), $request);

        return redirect()->route('pos.register', $request->user()->isAdmin()
            ? ['store_id' => $sale->store_id]
            : [])->with('completed_sale', [
                'sale_id' => $sale->getKey(),
                'sale_number' => $sale->sale_number,
                'total' => $sale->total,
            ]);
    }
}
