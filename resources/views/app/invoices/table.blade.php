@if ($invoices->isEmpty())
    <x-empty icon="receipt" title="No invoices found"><a href="{{ route('app.invoices.create') }}" class="btn btn-primary">Create invoice</a></x-empty>
@else
<div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Invoice</th>@unless ($hideCustomer ?? false)<th>Customer</th>@endunless<th>Date</th><th class="text-end">Total</th>@unless ($hideBalance ?? false)<th class="text-end">Balance</th>@endunless<th>Status</th></tr></thead>
    <tbody>@foreach ($invoices as $inv)
        <tr>
            <td class="text-nowrap"><a class="fw-medium" href="{{ route('app.invoices.show', $inv) }}">{{ $inv->label() }}</a></td>
            @unless ($hideCustomer ?? false)<td>{{ $inv->customerName() }}</td>@endunless
            <td class="text-nowrap">{{ $inv->invoice_date->format('d M Y') }}</td>
            <td class="text-end text-nowrap">@money($inv->grand_total)</td>
            @unless ($hideBalance ?? false)<td class="text-end text-nowrap">@if ($inv->isDraft() || $inv->isCancelled()) <span class="text-body-secondary">n/a</span> @else @money($inv->balance_due) @endif</td>@endunless
            <td class="text-nowrap"><x-status :invoice="$inv" /></td>
        </tr>@endforeach
    </tbody>
</table></div>
@endif
