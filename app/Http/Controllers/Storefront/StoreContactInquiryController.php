<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactInquiryRequest;
use App\Mail\ContactInquiryMail;
use App\Models\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class StoreContactInquiryController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(StoreContactInquiryRequest $request): RedirectResponse
    {
        $inquiry = ContactInquiry::query()->create([
            ...$request->validated(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $emailFailed = false;
        $recipients = [
            [
                'address' => config('mail.contact_recipient', 'info@gurniwaz.in'),
                'customer_copy' => false,
                'type' => 'admin',
            ],
            [
                'address' => $inquiry->email,
                'customer_copy' => true,
                'type' => 'customer',
            ],
        ];

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient['address'])->send(new ContactInquiryMail($inquiry, $recipient['customer_copy']));
            } catch (Throwable $exception) {
                $emailFailed = true;

                Log::error('Contact inquiry email notification failed.', [
                    'contact_inquiry_id' => $inquiry->getKey(),
                    'recipient_type' => $recipient['type'],
                    'exception_class' => $exception::class,
                ]);
            }
        }

        return redirect()->route('storefront.contact')
            ->with('contact_submission_status', $emailFailed ? 'saved_email_failed' : 'sent');
    }
}
