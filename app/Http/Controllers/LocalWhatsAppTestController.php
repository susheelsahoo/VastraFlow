<?php

namespace App\Http\Controllers;

use App\Services\OpenWaSessionManager;
use App\Services\OrderWhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocalWhatsAppTestController extends Controller
{
    public function create(): View
    {
        return view('local.whatsapp-test');
    }

    public function send(Request $request, OrderWhatsAppNotifier $notifier): RedirectResponse
    {
        $attributes = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9() .-]+$/'],
        ]);
        $result = $notifier->sendTestMessage($attributes['phone']);

        return back()
            ->with('whatsapp_test_result', $result)
            ->withInput();
    }

    public function start(Request $request, OpenWaSessionManager $sessionManager): RedirectResponse
    {
        $attributes = $request->validate([
            'relink' => ['sometimes', 'boolean'],
        ]);
        $result = $sessionManager->startSession((bool) ($attributes['relink'] ?? false));

        return back()->with('whatsapp_test_result', $result);
    }
}
