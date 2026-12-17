<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ProductReview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductReviewController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProductReview::class);

        $status = $request->string('status')->toString();
        $reviews = ProductReview::query()
            ->with('product:id,name')
            ->when(in_array($status, ['pending', 'approved'], true), fn ($query) => $query->where('is_approved', $status === 'approved'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reviews.index', ['reviews' => $reviews]);
    }

    public function update(Request $request, ProductReview $review): RedirectResponse
    {
        Gate::authorize('update', $review);
        $validated = $request->validate(['is_approved' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $review, $validated): void {
            $oldValues = $review->getAttributes();
            $review->update($validated);
            AuditLog::record('product_review.moderated', $request->user(), $review, $oldValues, $review->refresh()->getAttributes(), $request);
        });

        return back()->with('success', $validated['is_approved'] ? 'Review approved.' : 'Review returned to pending.');
    }

    public function destroy(Request $request, ProductReview $review): RedirectResponse
    {
        Gate::authorize('delete', $review);

        DB::transaction(function () use ($request, $review): void {
            AuditLog::record('product_review.deleted', $request->user(), $review, $review->getAttributes(), request: $request);
            $review->delete();
        });

        return back()->with('success', 'Review deleted.');
    }
}
