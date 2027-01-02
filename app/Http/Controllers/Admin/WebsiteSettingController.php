<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Settings\UpdateWebsiteSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWebsiteSettingRequest;
use App\Models\Store;
use App\Models\WebsiteSetting;
use App\Services\OpenWaSessionManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WebsiteSettingController extends Controller
{
    public function edit(OpenWaSessionManager $openWaSessionManager): View
    {
        Gate::authorize('viewAny', WebsiteSetting::class);

        $razorpayKeyId = (string) config('services.razorpay.key_id');

        return view('admin.settings.edit', [
            'websiteSetting' => WebsiteSetting::current(),
            'paymentGateway' => [
                'provider' => 'Razorpay',
                'credentialsConfigured' => filled($razorpayKeyId)
                    && filled(config('services.razorpay.key_secret')),
                'mode' => str_starts_with($razorpayKeyId, 'rzp_test_')
                    ? 'Test'
                    : (str_starts_with($razorpayKeyId, 'rzp_live_') ? 'Live' : 'Unknown'),
                'webhookConfigured' => filled(config('services.razorpay.webhook_secret')),
            ],
            'whatsApp' => $openWaSessionManager->cachedOverview(),
            'stores' => Store::query()
                ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
                ->orderBy('code')
                ->get(),
        ]);
    }

    public function connectWhatsApp(Request $request, OpenWaSessionManager $openWaSessionManager): RedirectResponse
    {
        Gate::authorize('viewAny', WebsiteSetting::class);
        $attributes = $request->validate([
            'relink' => ['sometimes', 'boolean'],
        ]);
        $result = $openWaSessionManager->startSession((bool) ($attributes['relink'] ?? false));

        if ($result['success']) {
            return redirect()->route('admin.settings.edit')->with('success', $result['message']);
        }

        $statusMessage = $result['status'] !== null ? ' (HTTP '.$result['status'].')' : '';

        return redirect()->route('admin.settings.edit')->with('error', $result['message'].$statusMessage);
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
