<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Settings\UpdateWebsiteSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWebsiteSettingRequest;
use App\Models\Store;
use App\Models\WebsiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class WebsiteSettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('viewAny', WebsiteSetting::class);

        return view('admin.settings.edit', [
            'websiteSetting' => WebsiteSetting::current(),
            'stores' => Store::query()
                ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->orderBy('code')
                ->get(),
        ]);
    }

    public function update(
        UpdateWebsiteSettingRequest $request,
        UpdateWebsiteSettings $updateWebsiteSettings,
    ): RedirectResponse {
        $updateWebsiteSettings->handle(
            WebsiteSetting::current(),
            $request->validated(),
            $request->user(),
            $request,
        );

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Website settings updated successfully.');
    }
}
