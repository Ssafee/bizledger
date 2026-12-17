@props(['name', 'label', 'bag' => 'default', 'id' => null])
@php($error = $errors->getBag($bag)->first($name))
<div class="mb-4 form-password-toggle">
    <label class="form-label" for="{{ $id ?? $name }}">{{ $label }}</label>
    <div class="input-group input-group-merge {{ $error ? 'is-invalid' : '' }}">
        <input type="password" id="{{ $id ?? $name }}" name="{{ $name }}" required {{ $attributes->merge(['class' => 'form-control'.($error ? ' is-invalid' : '')]) }}>
        <span class="input-group-text cursor-pointer"><i class="icon-base bx bx-hide"></i></span>
    </div>
    @if ($error)<div class="invalid-feedback d-block">{{ $error }}</div>@endif
</div>
