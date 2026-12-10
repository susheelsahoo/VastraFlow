<?php

namespace App\Http\Middleware;

use App\Enums\UserPermission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanUsePointOfSale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $canUsePointOfSale = $user?->hasPermission(UserPermission::UsePointOfSale) ?? false;

        if ($canUsePointOfSale && $user->isCashier()) {
            $store = $user->store;
            $canUsePointOfSale = $store !== null
                && $store->code === $user->role->requiredStoreCode()
                && $user->canAccessStore($store);
        }

        abort_unless($canUsePointOfSale, 403);

        return $next($request);
    }
}
