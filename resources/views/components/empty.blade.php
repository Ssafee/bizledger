@props(['icon' => 'file', 'title', 'text' => null])
<div class="text-center py-10 px-4">
    <i class="icon-base bx bx-{{ $icon }} icon-xl text-body-secondary mb-3"></i>
    <h6 class="mb-1">{{ $title }}</h6>
    @if ($text)<p class="text-body-secondary mb-4">{{ $text }}</p>@endif
    {{ $slot }}
</div>
