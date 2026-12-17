<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductReviewRequest;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class ProductReviewController extends Controller
{
    public function store(StoreProductReviewRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->status === ProductStatus::Published, 404);

        $validated = $request->validated();
        $orderItem = OrderItem::query()
            ->where('product_id', $product->getKey())
            ->whereHas('order', fn ($query) => $query
                ->where('order_number', strtoupper($validated['order_number']))
                ->where('customer_email', strtolower($validated['reviewer_email']))
                ->whereIn('status', ['fulfilled', 'completed']))
            ->whereDoesntHave('productReview')
            ->first();

        if (! $orderItem) {
            return back()->withInput()->withErrors([
                'order_number' => 'We could not verify a completed purchase for this product using those details.',
            ]);
        }

        $product->reviews()->create([
            'order_item_id' => $orderItem->getKey(),
            'reviewer_name' => $validated['reviewer_name'],
            'reviewer_email' => strtolower($validated['reviewer_email']),
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'body' => $validated['body'],
            'is_approved' => false,
        ]);

        return redirect()->route('storefront.products.show', $product->slug)
            ->with('review_submitted', 'Thank you. Your review is awaiting approval.');
    }
}
