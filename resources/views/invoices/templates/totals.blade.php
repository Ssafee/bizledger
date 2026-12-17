@use('App\Support\Decimal')
<table class="after"><tr>
    <td class="notes">
        @if ($invoice->notes)<div class="label">Notes</div><div class="pre">{{ $invoice->notes }}</div>@endif
        @if ($invoice->terms)<div class="label">Terms and conditions</div><div class="pre">{{ $invoice->terms }}</div>@endif
    </td>
    <td style="width:45%"><table class="totals">
        <tr><td>Subtotal</td><td class="r">@money($invoice->subtotal, $cur)</td></tr>
        @if ($hasDiscount)<tr><td>Discount</td><td class="r">@money('-'.$invoice->discount_total, $cur)</td></tr>@endif
        @if ($hasTax)
            <tr><td>Value excluding tax</td><td class="r">{{ Decimal::money(bcsub($invoice->subtotal, $invoice->discount_total, 2), $cur) }}</td></tr>
            @foreach ($taxBreakdown as $tax)<tr><td>{{ $tax['name'] }} ({{ Decimal::trim($tax['rate']) }}%)</td><td class="r">@money($tax['amount'], $cur)</td></tr>@endforeach
        @endif
        <tr class="grand"><td>Total</td><td class="r">@money($invoice->grand_total, $cur)</td></tr>
        <tr><td>Paid</td><td class="r">@money($invoice->amount_paid, $cur)</td></tr>
        <tr class="due"><td>Balance due</td><td class="r">@money($invoice->balance_due, $cur)</td></tr>
    </table></td>
</tr></table>
