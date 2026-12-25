@extends('layouts.pos')

@section('title', 'Sale '.$sale->sale_number)

@section('content')
    <section class="pos-sale-detail" aria-labelledby="saleDetailHeading">
        <div class="pos-sales-heading">
            <div>
                <span class="pos-eyebrow">{{ $sale->store->name }} · {{ $sale->status->value }}</span>
                <h1 id="saleDetailHeading">{{ $sale->sale_number }}</h1>
                <p>Completed {{ $sale->completed_at?->format('d M Y, h:i A') }} by {{ $sale->cashier->name }}.</p>
            </div>
            <div class="pos-sales-heading-actions">
                <a href="{{ route('pos.sales.receipt', $sale) }}" class="btn pos-sales-primary">Print receipt</a>
                <a href="{{ route('pos.sales.index') }}" class="btn pos-sales-back">All sales</a>
            </div>
        </div>

        <section class="pos-sales-card" aria-labelledby="saleItemsHeading">
            <div class="pos-sales-card-heading"><div><h2 id="saleItemsHeading">Items</h2></div></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Product</th><th scope="col">Variant / SKU</th><th scope="col" class="text-end">Qty</th><th scope="col" class="text-end">Unit price</th><th scope="col" class="text-end">Discount</th><th scope="col" class="text-end">Line total</th></tr></thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <th scope="row">{{ $item->product_name }}</th>
                                <td>{{ $item->colour }} · {{ $item->size }}<small class="d-block text-body-secondary">{{ $item->sku }}</small></td>
                                <td class="text-end">{{ number_format($item->quantity) }}</td>
                                <td class="text-end">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="text-end">₹{{ number_format((float) $item->discount_amount, 2) }}</td>
                                <td class="text-end">₹{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="pos-sale-detail-bottom">
            <section class="pos-sales-card" aria-labelledby="paymentInfoHeading">
                <div class="pos-sales-card-heading"><div><h2 id="paymentInfoHeading">Payment</h2></div></div>
                <div class="pos-sale-payment-list">
                    @foreach ($sale->payments as $payment)
                        <div><span>{{ str($payment->payment_method)->upper() }} · {{ $payment->status->value }}</span><strong>₹{{ number_format((float) $payment->amount, 2) }}</strong></div>
                    @endforeach
                </div>
            </section>

            <section class="pos-sales-card" aria-labelledby="saleTotalsHeading">
                <div class="pos-sales-card-heading"><div><h2 id="saleTotalsHeading">Sale totals</h2></div></div>
                <div class="pos-sale-totals">
                    <div><span>Subtotal</span><strong>₹{{ number_format((float) $sale->subtotal, 2) }}</strong></div>
                    <div><span>Discount</span><strong>− ₹{{ number_format((float) $sale->discount_total, 2) }}</strong></div>
                    @if ((float) $sale->tax_total > 0)
                        <div><span>Tax</span><strong>₹{{ number_format((float) $sale->tax_total, 2) }}</strong></div>
                    @else
                        <p class="pos-tax-note">Selling prices are GST-inclusive. A rate and HSN breakup is not configured.</p>
                    @endif
                    <div class="is-total"><span>Paid</span><strong>₹{{ number_format((float) $sale->total, 2) }}</strong></div>
                </div>
            </section>
        </div>
    </section>
@endsection
