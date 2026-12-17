@if ($seller['address'] ?? null)<div class="pre">{{ $seller['address'] }}</div>@endif
@if ($place($seller))<div>{{ $place($seller) }}</div>@endif
@if ($contact = implode(' | ', array_filter([$seller['phone'] ?? null, $seller['email'] ?? null])))<div>{{ $contact }}</div>@endif
@if ($seller['website'] ?? null)<div>{{ $seller['website'] }}</div>@endif
@if ($seller['ntn'] ?? null)<div>NTN: {{ $seller['ntn'] }}</div>@endif
@if ($seller['strn'] ?? null)<div>STRN: {{ $seller['strn'] }}</div>@endif
@if ($seller['provincial_tax_number'] ?? null)<div>{{ $seller['provincial_tax_authority'] }} No: {{ $seller['provincial_tax_number'] }}</div>@endif
