@props(['name', 'label', 'checked' => false, 'hint' => null])
{{-- After a failed save an unticked box is absent from old input, so check whether there is any. --}}
@php($on = session()->hasOldInput() ? (bool) old($name) : $checked)
<div class="form-check form-switch mb-4">
    <input class="form-check-input {{ $errors->has($name) ? 'is-invalid' : '' }}" type="checkbox" role="switch" id="{{ $name }}" name="{{ $name }}" value="1" @checked($on)>
    <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
    @if ($hint)<div class="form-text">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
