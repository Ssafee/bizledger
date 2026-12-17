@props(['label', 'value', 'icon', 'tone' => 'primary', 'hint' => null])
<div class="card h-100">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="text-body-secondary">{{ $label }}</span>
            <span class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-{{ $tone }}"><i class="icon-base bx bx-{{ $icon }}"></i></span></span>
        </div>
        <h4 class="mb-0 text-break">{{ $value }}</h4>
        @if ($hint)<small class="text-body-secondary">{{ $hint }}</small>@endif
    </div>
</div>
