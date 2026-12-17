<div class="b" style="font-size:13px">{{ $buyer['name'] }}</div>
@if ($buyer['contact_person'] ?? null)<div>{{ $buyer['contact_person'] }}</div>@endif
@if ($buyer['billing_address'] ?? null)<div class="pre">{{ $buyer['billing_address'] }}</div>@endif
@if ($place($buyer))<div>{{ $place($buyer) }}</div>@endif
@if ($buyer['phone'] ?? null)<div>{{ $buyer['phone'] }}</div>@endif
@if ($buyer['email'] ?? null)<div>{{ $buyer['email'] }}</div>@endif
@if ($buyer['ntn'] ?? null)<div>NTN: {{ $buyer['ntn'] }}</div>@endif
@if ($buyer['strn'] ?? null)<div>STRN: {{ $buyer['strn'] }}</div>@endif
