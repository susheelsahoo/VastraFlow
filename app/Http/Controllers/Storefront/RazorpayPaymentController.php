<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\RazorpayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RazorpayPaymentController extends Controller
{
    public function verify(Request $request, RazorpayGateway $gateway): JsonResponse
    {
        $attributes = $request->validate([
            'payment_id' => ['required', 'integer', 'min:1'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/i'],
        ]);

        $payment = Payment::query()
            ->with('order')
            ->whereKey($attributes['payment_id'])
            ->where('provider', 'razorpay')
            ->where('provider_reference', $attributes['razorpay_order_id'])
            ->firstOrFail();

        if ($payment->status === PaymentStatus::Paid) {
            return response()->json(['verified' => true]);
        }

        if (! $gateway->verifyPaymentSignature(
            $attributes['razorpay_order_id'],
            $attributes['razorpay_payment_id'],
            $attributes['razorpay_signature'],
        )) {
            throw ValidationException::withMessages([
                'payment' => 'The payment confirmation could not be verified. Please contact the store before trying again.',
            ]);
        }

        $providerPayment = $gateway->fetchPayment($attributes['razorpay_payment_id']);
        if (($providerPayment['status'] ?? null) !== 'captured'
            || ($providerPayment['order_id'] ?? null) !== $attributes['razorpay_order_id']
            || (int) ($providerPayment['amount'] ?? 0) !== (int) round((float) $payment->amount * 100)
            || ($providerPayment['currency'] ?? null) !== $payment->currency) {
            throw ValidationException::withMessages([
                'payment' => 'Razorpay has not confirmed this payment as captured. Please retry or contact the store.',
            ]);
        }

        DB::transaction(function () use ($payment, $attributes): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($lockedPayment->status === PaymentStatus::Paid) {
                return;
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Paid,
                'provider_reference' => $attributes['razorpay_order_id'],
                'paid_at' => now(),
            ]);
        });

        $order = $payment->order;
        $request->session()->flash('order_number', $order->order_number);
        $request->session()->flash('order_total', $order->total);
        $request->session()->flash('order_email', $order->customer_email);
        $request->session()->flash('order_delivery', $order->delivery_method);
        $request->session()->flash('order_name', trim($order->first_name.' '.$order->last_name));

        return response()->json(['verified' => true]);
    }

    public function webhook(Request $request, RazorpayGateway $gateway): JsonResponse
    {
        $signature = (string) $request->header('X-Razorpay-Signature');
        if (! $gateway->verifyWebhookSignature($request->getContent(), $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 400);
        }

        $payload = $request->json()->all();
        $event = $payload['event'] ?? null;
        $providerPayment = $payload['payload']['payment']['entity'] ?? null;
        if (! in_array($event, ['payment.captured', 'payment.failed'], true) || ! is_array($providerPayment)) {
            return response()->json(['received' => true]);
        }

        $payment = Payment::query()
            ->where('provider', 'razorpay')
            ->where('provider_reference', $providerPayment['order_id'] ?? '')
            ->first();
        if ($payment === null) {
            return response()->json(['received' => true]);
        }

        if ((int) ($providerPayment['amount'] ?? 0) !== (int) round((float) $payment->amount * 100)
            || ($providerPayment['currency'] ?? null) !== $payment->currency) {
            return response()->json(['message' => 'Payment details do not match the order.'], 400);
        }

        DB::transaction(function () use ($payment, $event): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($lockedPayment->status === PaymentStatus::Paid) {
                return;
            }

            if ($event === 'payment.captured') {
                $lockedPayment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_at' => now(),
                ]);

                return;
            }

            if ($lockedPayment->status === PaymentStatus::Pending) {
                $lockedPayment->update([
                    'status' => PaymentStatus::Failed,
                    'failed_at' => now(),
                ]);
            }
        });

        return response()->json(['received' => true]);
    }
}
