@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => null, 'placeholder' => null, 'bag' => 'default', 'id' => null])
@php
    $id ??= $name;
    $current = old($name, $value);
    $error = $errors->getBag($bag)->first($name);
    $class = ($options !== null ? 'form-select' : 'form-control').($error ? ' is-invalid' : '');
    $aria = $error || $hint ? ['aria-describedby' => $id.'-help'] : [];
@endphp
<div class="mb-4">
    <label class="form-label" for="{{ $id }}">{{ $label }}@if ($attributes->has('required'))<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge(['class' => $class] + $aria) }}>
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" placeholder="{{ $placeholder }}" {{ $attributes->merge(['class' => $class, 'rows' => 3] + $aria) }}>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if ($type !== 'file') value="{{ $current }}" @endif placeholder="{{ $placeholder }}" {{ $attributes->merge(['class' => $class.($type === 'color' ? ' form-control-color' : '')] + $aria) }}>
    @endif
    @if ($error)<div class="invalid-feedback d-block" id="{{ $id }}-help">{{ $error }}</div>@elseif ($hint)<div class="form-text" id="{{ $id }}-help">{{ $hint }}</div>@endif
</div>
