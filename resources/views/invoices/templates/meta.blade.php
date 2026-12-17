<table class="meta">
    <tr><td class="muted">Invoice no.</td><td class="r b">{{ $invoice->label() }}</td></tr>
    <tr><td class="muted">Date</td><td class="r">{{ $invoice->invoice_date->format('d M Y') }}</td></tr>
    @if ($invoice->due_date)<tr><td class="muted">Due date</td><td class="r">{{ $invoice->due_date->format('d M Y') }}</td></tr>@endif
    @if ($invoice->payment_method)<tr><td class="muted">Payment method</td><td class="r">{{ $invoice->payment_method }}</td></tr>@endif
</table>
