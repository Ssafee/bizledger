@use('App\Support\Decimal')
<table class="items {{ $hasTax ? 'wide' : '' }}">
    <thead><tr>
        <th style="width:{{ $hasTax ? '4%' : '5%' }}">#</th>
        <th>Description</th>
        <th class="num" style="width:{{ $hasTax ? '11%' : '13%' }}">Quantity</th>
        <th class="num" style="width:{{ $hasTax ? '10.5%' : '12%' }}">Unit price</th>
        @if ($hasDiscount)<th class="num" style="width:{{ $hasTax ? '9.5%' : '11%' }}">Discount</th>@endif
        @if ($hasTax)<th class="num" style="width:{{ $hasTax ? '11.5%' : '13%' }}">Excl. tax</th><th class="num" style="width:{{ $hasTax ? '10%' : '11%' }}">Tax</th>@endif
        <th class="num" style="width:{{ $hasTax ? '12%' : '14%' }}">{{ $hasTax ? 'Incl. tax' : 'Amount' }}</th>
    </tr></thead>
    <tbody>
    @foreach ($invoice->items as $i => $item)
        <tr class="{{ $i % 2 ? 'even' : 'odd' }}">
            <td>{{ $i + 1 }}</td>
            <td><span class="b">{{ $item->product_name_snapshot }}</span>@if ($item->description_snapshot)<div class="muted small pre">{{ $item->description_snapshot }}</div>@endif</td>
            <td class="num">{{ Decimal::trim($item->quantity) }} {{ $item->unit_snapshot }}</td>
            <td class="num">@money($item->unit_price, null)</td>
            @if ($hasDiscount)<td class="num">@money($item->discount_amount, null)</td>@endif
            @if ($hasTax)<td class="num">{{ Decimal::money(bcsub($item->line_subtotal, $item->discount_amount, 2), null) }}</td><td class="num">@money($item->tax_amount, null)@if ($item->tax_type)<div class="small muted">{{ Decimal::trim($item->tax_rate) }}%</div>@endif @if (bccomp((string) $item->further_tax_amount, '0', 2) > 0)<div class="small muted">+ @money($item->further_tax_amount, null)</div>@endif</td>@endif
            <td class="num">@money($item->line_total, null)</td>
        </tr>
    @endforeach
    </tbody>
</table>
