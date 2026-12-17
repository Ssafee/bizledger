@props(['invoice'])
@php([$label, $tone] = \App\Models\Invoice::STATUSES[$invoice->status])
<span class="badge bg-label-{{ $tone }}">{{ $label }}</span>@if ($invoice->isOverdue()) <span class="badge bg-label-danger">Overdue</span>@endif
