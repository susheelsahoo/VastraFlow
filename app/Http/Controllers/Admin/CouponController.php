<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\AuditLog;
use App\Models\Coupon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Coupon::class);

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $coupons = Coupon::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('code', "%{$search}%")
                ->orWhereLike('name', "%{$search}%")))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.coupons.index', ['coupons' => $coupons]);
    }

    public function create(): View
    {
        Gate::authorize('create', Coupon::class);

        return view('admin.coupons.create');
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = DB::transaction(function () use ($request): Coupon {
            $coupon = Coupon::query()->create($request->validated());
            AuditLog::record('coupon.created', $request->user(), $coupon, newValues: $coupon->getAttributes(), request: $request);

            return $coupon;
        });

        return redirect()->route('admin.coupons.edit', $coupon)->with('success', 'Coupon created successfully.');
    }

    public function edit(Coupon $coupon): View
    {
        Gate::authorize('update', $coupon);

        return view('admin.coupons.edit', ['coupon' => $coupon]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        DB::transaction(function () use ($request, $coupon): void {
            $oldValues = $coupon->getAttributes();
            $coupon->update($request->validated());
            AuditLog::record('coupon.updated', $request->user(), $coupon, $oldValues, $coupon->refresh()->getAttributes(), $request);
        });

        return redirect()->route('admin.coupons.edit', $coupon)->with('success', 'Coupon updated successfully.');
    }

    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        Gate::authorize('delete', $coupon);

        DB::transaction(function () use ($request, $coupon): void {
            AuditLog::record('coupon.deleted', $request->user(), $coupon, $coupon->getAttributes(), request: $request);
            $coupon->delete();
        });

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted successfully.');
    }
}
