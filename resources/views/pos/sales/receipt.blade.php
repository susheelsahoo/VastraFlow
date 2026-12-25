@extends('layouts.pos')

@section('title', 'Receipt '.$sale->sale_number)

@section('content')
    <section class="pos-receipt-page" aria-labelledby="receiptHeading">
        <div class="pos-receipt-actions">
            <a href="{{ route('pos.sales.show', $sale) }}" class="btn pos-sales-back">Back to sale</a>
            <button type="button" class="btn pos-sales-primary" onclick="window.print()">Print receipt</button>
        </div>

        <article class="pos-receipt">
            <header class="pos-receipt-header">
                <h1 id="receiptHeading">{{ $sale->store->name }}</h1>
                @if ($sale->store->address_line_1)
                    <p>{{ $sale->store->address_line_1 }}@if ($sale->store->address_line_2), {{ $sale->store->address_line_2 }}@endif</p>
                @endif
                <p>{{ collect([$sale->store->city, $sale->store->state, $sale->store->postal_code])->filter()->implode(', ') }}</p>
                @if ($sale->store->phone)<p>Phone: {{ $sale->store->phone }}</p>@endif
                @if ($sale->store->email)<p>{{ $sale->store->email }}</p>@endif
                @if ($sale->store->receipt_header)<p class="pos-receipt-custom-copy">{{ $sale->store->receipt_header }}</p>@endif
                <strong>SALE RECEIPT</strong>
            </header>

            <dl class="pos-receipt-meta">
                <div><dt>Receipt</dt><dd>{{ $sale->sale_number }}</dd></div>
                <div><dt>Date</dt><dd>{{ $sale->completed_at?->format('d M Y, h:i A') }}</dd></div>
                <div><dt>Cashier</dt><dd>{{ $sale->cashier->name }}</dd></div>
            </dl>

            <table class="pos-receipt-items">
                <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Amount</th></tr></thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product_name }}</strong>
                                <small>{{ $item->colour }} · {{ $item->size }}</small>
                                @if ((float) $item->discount_amount > 0)
                                    <small>Discount: − ₹{{ number_format((float) $item->discount_amount, 2) }}</small>
                                @endif
                            </td>
                            <td>{{ number_format($item->quantity) }}</td>
                            <td>₹{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <dl class="pos-receipt-totals">
                <div><dt>Subtotal</dt><dd>₹{{ number_format((float) $sale->subtotal, 2) }}</dd></div>
                <div><dt>Discount</dt><dd>− ₹{{ number_format((float) $sale->discount_total, 2) }}</dd></div>
                @if ((float) $sale->tax_total > 0)
                    <div><dt>Tax</dt><dd>₹{{ number_format((float) $sale->tax_total, 2) }}</dd></div>
                @endif
                <div class="is-total"><dt>Total paid</dt><dd>₹{{ number_format((float) $sale->total, 2) }}</dd></div>
            </dl>

            <div class="pos-receipt-payment">
                <strong>Payment</strong>
                @foreach ($sale->payments as $payment)
                    <span>{{ str($payment->payment_method)->upper() }} · ₹{{ number_format((float) $payment->amount, 2) }}</span>
                @endforeach
            </div>

            <p class="pos-receipt-tax-note">Selling prices include GST. GST rate/HSN breakup is not configured on this receipt.</p>
            @if ($sale->store->receipt_footer)
                <footer class="pos-receipt-footer">{{ $sale->store->receipt_footer }}</footer>
            @else
                <footer class="pos-receipt-footer">Thank you for shopping with us.</footer>
            @endif
        </article>
    </section>
@endsection
