@php
    $messages = array_filter([
        'success' => session('success') ?? match (session('status')) {
            'password-updated' => 'Password changed.',
            'profile-information-updated' => 'Account details saved.',
            default => null,
        },
        'danger' => session('error'),
        'warning' => session('warning'),
    ]);
@endphp
@foreach ($messages as $type => $message)
    <div class="alert alert-{{ $type }} alert-dismissible" role="alert">{{ $message }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
@endforeach
@foreach ($errors->getBags() as $bag)
    @if ($bag->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-1">@foreach (array_slice(array_unique($bag->all()), 0, 6) as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
@endforeach
