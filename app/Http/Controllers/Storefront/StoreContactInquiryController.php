<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactInquiryRequest;
use App\Mail\ContactInquiryMail;
use App\Models\ContactInquiry;
use App\Models\WebsiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class StoreContactInquiryController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(StoreContactInquiryRequest $request): RedirectResponse|JsonResponse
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

        if ($request->expectsJson()) {
            $contactEmail = WebsiteSetting::query()->first()?->contact_email ?: 'jatinder09981@gmail.com';

            return response()->json([
                'status' => $emailFailed ? 'saved_email_failed' : 'sent',
                'message' => $emailFailed
                    ? 'Your inquiry was saved, but one or more email notifications could not be sent. Please contact us at '.$contactEmail.'.'
                    : 'Thank you. Your inquiry was saved, and we sent a confirmation to your email.',
            ]);
        }

        return redirect()->to(route('storefront.contact').'#contact-inquiry')
            ->with('contact_submission_status', $emailFailed ? 'saved_email_failed' : 'sent');
    }
}
